<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Menu;
use App\Models\Warung;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class OwnerWarungController extends Controller
{
    private function authorizeOwner(Warung $warung): void
    {
        if ($warung->owner_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengelola warung ini.');
        }
    }

    private function formatWhatsapp(string $phone): string
    {
        $digits = preg_replace('/\D+/', '',$phone);
        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }
        return $digits;
    }

    public function index()
    {
        // Jika akun yang login adalah admin, arahkan ke dashboard admin (akan dibuat di tahap berikutnya)
        if (auth()->user()->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        $warungs = Warung::with(['categories', 'menus', 'deliveryRules'])
            ->where('owner_id', auth()->id())
            ->latest()
            ->get();

        return view('dashboard', compact('warungs'));
    }

    public function create()
    {
        $categories = Category::orderBy('category_name')->get();
        return view('owner.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated =$request->validate([
            'warung_name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'address' => 'required|string',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'whatsapp' => 'required|string|max:20',
            'photo' => 'nullable|image|max:2048',
            'categories' => 'required|array|min:1',
            'categories.*' => 'exists:categories,id',
            'max_distance_km' => 'required|numeric|min:0.1|max:50',
            'delivery_type' => 'required|in:mandiri,pihak_ketiga',
            'minimum_order' => 'required|integer|min:0',
            'delivery_fee' => 'required|integer|min:0',
            'packaging_fee' => 'required|integer|min:0',
        ]);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath =$request->file('photo')->store('warungs', 'public');
        }

        $warung = Warung::create([
            'owner_id' => auth()->id(),
            'warung_name' => $validated['warung_name'],
            'description' => $validated['description'] ?? null,
            'address' => $validated['address'],
            'latitude' => $validated['latitude'],
            'longitude' => $validated['longitude'],
            'whatsapp' => $this->formatWhatsapp($validated['whatsapp']),
            'photo' => $photoPath,
            'status' => 'draft', // Awal selalu berstatus draft sebelum diajukan
            'delivery_active' => $request->boolean('delivery_active', true),
        ]);

        $warung->categories()->sync($validated['categories']);

        $warung->deliveryRules()->create([
            'max_distance_km' => $validated['max_distance_km'],
            'delivery_type' => $validated['delivery_type'],
            'minimum_order' => $validated['minimum_order'],
            'delivery_fee' => $validated['delivery_fee'],
            'packaging_fee' => $validated['packaging_fee'],
            'is_fee_confirmed' => $request->boolean('is_fee_confirmed'),
        ]);

        // Buat jadwal default Senin - Minggu agar mudah diatur pemilik
        $days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
        foreach ($days as $day) {$warung->operatingHours()->create([
                'day' => $day,
                'open_time' => '09:00:00',
                'close_time' => '21:00:00',
                'is_closed' => false,
            ]);
        }

        return redirect()
            ->route('owner.warungs.manage', $warung->id)
            ->with('success', 'Draf warung berhasil dibuat! Lengkapi daftar menu lalu ajukan verifikasi ke Admin.');
    }

    public function manage(Warung $warung)
    {
        $this->authorizeOwner($warung);

        $warung->load(['categories', 'deliveryRules', 'operatingHours', 'menus']);$categories = Category::orderBy('category_name')->get();

        return view('owner.manage', compact('warung', 'categories'));
    }

    public function update(Request $request, Warung$warung)
    {
        $this->authorizeOwner($warung);

        $validated =$request->validate([
            'warung_name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'address' => 'required|string',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'whatsapp' => 'required|string|max:20',
            'photo' => 'nullable|image|max:2048',
            'categories' => 'required|array|min:1',
            'categories.*' => 'exists:categories,id',
            'max_distance_km' => 'required|numeric|min:0.1|max:50',
            'delivery_type' => 'required|in:mandiri,pihak_ketiga',
            'minimum_order' => 'required|integer|min:0',
            'delivery_fee' => 'required|integer|min:0',
            'packaging_fee' => 'required|integer|min:0',
        ]);

        $formattedWa = $this->formatWhatsapp($validated['whatsapp']);

        // Cek apakah identitas inti berubah pada warung yang sudah published
        $identityChanged = (
            $warung->warung_name !==$validated['warung_name'] ||
            $warung->address !==$validated['address'] ||
            (float) $warung->latitude !== (float)$validated['latitude'] ||
            (float) $warung->longitude !== (float)$validated['longitude'] ||
            $warung->whatsapp !==$formattedWa
        );

        $newStatus =$warung->status;
        $notice = 'Informasi warung, aturan delivery, dan jadwal berhasil diperbarui.';

        if ($warung->status === 'published' && $identityChanged) {$newStatus = 'pending';
            $notice = 'Perubahan nama warung, alamat/koordinat, atau nomor WhatsApp terdeteksi. Warung sementara dinonaktifkan dari publik hingga diverifikasi ulang oleh Administrator.';
        }

        $photoPath =$warung->photo;
        if ($request->hasFile('photo')) {
            if ($photoPath) {
                Storage::disk('public')->delete($photoPath);
            }
            $photoPath =$request->file('photo')->store('warungs', 'public');
        }

        $warung->update([
            'warung_name' => $validated['warung_name'],
            'description' => $validated['description'] ?? null,
            'address' => $validated['address'],
            'latitude' => $validated['latitude'],
            'longitude' => $validated['longitude'],
            'whatsapp' => $formattedWa,
            'photo' => $photoPath,
            'status' => $newStatus,
            'delivery_active' => $request->boolean('delivery_active'),
        ]);

        $warung->categories()->sync($validated['categories']);

        $warung->deliveryRules()->updateOrCreate(
            ['warung_id' => $warung->id],
            [
                'max_distance_km' => $validated['max_distance_km'],
                'delivery_type' => $validated['delivery_type'],
                'minimum_order' => $validated['minimum_order'],
                'delivery_fee' => $validated['delivery_fee'],
                'packaging_fee' => $validated['packaging_fee'],
                'is_fee_confirmed' => $request->boolean('is_fee_confirmed'),
            ]
        );

        // Update jadwal operasional Senin - Minggu
        if ($request->has('hours')) {
            foreach ($request->input('hours') as $hourId =>$hourData) {
                $warung->operatingHours()->where('id',$hourId)->update([
                    'open_time' => $hourData['open_time'] ?? '09:00:00',
                    'close_time' => $hourData['close_time'] ?? '21:00:00', 'is_closed' => isset($hourData['is_closed']),
                ]);
            }
        }

        return back()->with('success', $notice);
    }

    public function submitVerification(Warung $warung)
    {
        $this->authorizeOwner($warung);

        if ($warung->menus()->where('is_active', true)->count() === 0) {
            return back()->with('error', 'Tambahkan minimal 1 menu aktif sebelum mengajukan publikasi warung.');
        }

        $warung->update(['status' => 'pending']);

        return back()->with('success', 'Pengajuan publikasi warung berhasil dikirim dan sedang menunggu persetujuan Administrator.');
    }

    public function toggleArchive(Warung $warung)
    {
        $this->authorizeOwner($warung);

        if ($warung->status === 'published') {$warung->update(['status' => 'archived']);
            return back()->with('success', 'Warung berhasil diarsipkan dan disembunyikan dari halaman publik.');
        }

        if ($warung->status === 'archived') {$warung->update(['status' => 'pending']);
            return back()->with('success', 'Warung diajukan kembali untuk diverifikasi Administrator sebelum terbit.');
        }

        return back()->with('error', 'Status warung saat ini tidak dapat diarsipkan.');
    }

    public function storeMenu(Request $request, Warung$warung)
    {
        $this->authorizeOwner($warung);

        $validated =$request->validate([
            'menu_name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|integer|min:500',
            'menu_type' => 'required|in:paket,nasi,lauk,minuman',
            'availability' => 'required|in:tersedia,habis,belum_diperbarui',
        ]);

        $warung->menus()->create([
            'menu_name' => $validated['menu_name'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'menu_type' => $validated['menu_type'],
            'availability' => $validated['availability'],
            'is_active' => true,
            'status_updated_at' => now(),
        ]);

        return back()->with('success', 'Menu baru berhasil ditambahkan.');
    }

    public function updateMenuAvailability(Request $request, Menu$menu)
    {
        $this->authorizeOwner($menu->warung);

        $validated =$request->validate([
            'availability' => 'required|in:tersedia,habis,belum_diperbarui',
        ]);

        // Pembaruan status harian (Lauk Hari Ini) mencatat timestamp terbaru
        $menu->update([
            'availability' => $validated['availability'],
            'status_updated_at' => now(),
        ]);

        return back()->with('success', "Status ketersediaan '{$menu->menu_name}' diperbarui menjadi " . strtoupper(str_replace('_', ' ', $validated['availability'])) . ".");
    }

    public function updateMenuPrice(Request $request, Menu$menu)
    {
        $this->authorizeOwner($menu->warung);

        $validated =$request->validate([
            'price' => 'required|integer|min:500',
        ]);

        // Sesuai proposal: pembaruan harga TIDAK otomatis mengubah status ketersediaan harian
        $menu->update([
            'price' => $validated['price'],
        ]);

        return back()->with('success', "Harga menu '{$menu->menu_name}' berhasil diperbarui.");
    }

    public function destroyMenu(Menu $menu)
    {
        $this->authorizeOwner($menu->warung);$menu->delete();

        return back()->with('success', 'Menu berhasil dihapus.');
    }
}