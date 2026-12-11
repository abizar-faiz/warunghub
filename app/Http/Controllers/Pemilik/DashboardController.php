<?php

namespace App\Http\Controllers\Pemilik;

use App\Domain\Audit;
use App\Domain\WarungSummary;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Location;
use App\Models\Menu;
use App\Models\MenuAvailability;
use App\Models\OperatingHour;
use App\Models\Warung;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $now = Carbon::now('Asia/Jakarta');

        $warungs = $user->warungs()
            ->with(['categories', 'menus.availabilities', 'deliveryRules', 'operatingHours'])
            ->orderBy('name')
            ->get();

        $rows = $warungs->map(function (Warung $warung) use ($now) {
            $problems = $warung->publicationProblems();

            return [
                'warung' => $warung,
                'summary' => WarungSummary::for($warung, null, $now),
                'problems' => $problems,
                'owner_problems' => array_filter($problems, fn ($problem) => self::isOwnerFixable($problem)),
                'admin_problems' => array_filter($problems, fn ($problem) => ! self::isOwnerFixable($problem)),
            ];
        });

        return view('pemilik.dashboard', [
            'rows' => $rows,
            'now' => $now,
        ]);
    }

    /**
     * Syarat yang bisa diperbaiki pemilik sendiri lewat area pemilik.
     * Sisanya (aturan cakupan antar) hanya bisa diubah admin.
     */
    private static function isOwnerFixable(string $problem): bool
    {
        foreach (['cakupan', 'antar', 'tarif', 'ongkir'] as $keyword) {
            if (str_contains(mb_strtolower($problem), $keyword)) {
                return false;
            }
        }

        return true;
    }

    public function createWarung()
    {
        return view('pemilik.warung-create', [
            'categories' => Category::orderBy('name')->get(),
            'locations' => Location::whereIn('type', [Location::TYPE_KECAMATAN, Location::TYPE_KELURAHAN])
                ->with('parent')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function storeWarung(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'address' => ['required', 'string'],
            'location_id' => ['required', 'exists:locations,id'],
            'whatsapp' => ['required', 'string', 'max:20'],
            'categories' => ['required', 'array', 'min:1'],
            'categories.*' => ['exists:categories,id'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $whatsapp = (new Warung())->normalizeWhatsapp($validated['whatsapp']);

        $warung = Warung::create([
            'owner_id' => auth()->id(),
            'name' => $validated['name'],
            'slug' => Warung::slugify($validated['name']),
            'description' => $validated['description'] ?? null,
            'address' => $validated['address'],
            'location_id' => $validated['location_id'],
            'timezone' => 'Asia/Jakarta',
            'whatsapp' => $whatsapp,
            'photo' => $request->hasFile('photo') ? $request->file('photo')->store('warungs', 'public') : null,
            'status' => Warung::STATUS_DRAFT,
            'delivery_active' => true,
        ]);

        $warung->categories()->sync($validated['categories']);

        foreach (OperatingHour::DAYS as $day => $label) {
            $warung->operatingHours()->create([
                'day' => $day,
                'open_time' => '10:00',
                'close_time' => '21:00',
                'is_closed' => false,
            ]);
        }

        Audit::log('warung.created_owner', $warung);

        return redirect()
            ->route('pemilik.warung.edit', $warung)
            ->with('success', 'Warung dibuat sebagai draf. Lengkapi menu dan aturan antar, lalu ajukan verifikasi ke admin.');
    }

    public function editWarung(Warung $warung)
    {
        $this->authorizeWarung($warung);

        $warung->load(['categories', 'operatingHours']);

        return view('pemilik.warung-edit', [
            'warung' => $warung,
            'categories' => Category::orderBy('name')->get(),
            'locations' => Location::whereIn('type', [Location::TYPE_KECAMATAN, Location::TYPE_KELURAHAN])
                ->with('parent')
                ->orderBy('name')
                ->get(),
            'problems' => $warung->publicationProblems(),
        ]);
    }

    public function updateWarung(Request $request, Warung $warung)
    {
        $this->authorizeWarung($warung);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'address' => ['required', 'string'],
            'location_id' => ['required', 'exists:locations,id'],
            'whatsapp' => ['required', 'string', 'max:20'],
            'categories' => ['required', 'array', 'min:1'],
            'categories.*' => ['exists:categories,id'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $identityChanged = $warung->name !== $validated['name']
            || $warung->address !== $validated['address']
            || (int) $warung->location_id !== (int) $validated['location_id']
            || $warung->whatsapp !== $warung->normalizeWhatsapp($validated['whatsapp']);

        $status = $warung->status;
        $notice = 'Data warung diperbarui.';

        if ($warung->status === Warung::STATUS_PUBLISHED && $identityChanged) {
            $status = Warung::STATUS_DRAFT;
            $notice = 'Nama, alamat, wilayah, atau WhatsApp berubah. Warung kembali ke draf dan perlu verifikasi ulang admin sebelum tampil publik.';
        }

        if ($request->hasFile('photo')) {
            if ($warung->photo) {
                Storage::disk('public')->delete($warung->photo);
            }
            $photo = $request->file('photo')->store('warungs', 'public');
        } else {
            $photo = $warung->photo;
        }

        $slug = $validated['name'] !== $warung->name
            ? Warung::slugify($validated['name'], $warung->id)
            : $warung->slug;

        $warung->update([
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'address' => $validated['address'],
            'location_id' => $validated['location_id'],
            'whatsapp' => $warung->normalizeWhatsapp($validated['whatsapp']),
            'photo' => $photo,
            'status' => $status,
            'version' => $warung->version + 1,
        ]);

        $warung->categories()->sync($validated['categories']);

        $this->syncHours($warung, $request);

        Audit::log('warung.updated_owner', $warung);

        return back()->with('success', $notice);
    }

    public function toggleDelivery(Request $request, Warung $warung)
    {
        $this->authorizeWarung($warung);

        $active = $request->boolean('delivery_active');
        $attributes = ['delivery_active' => $active, 'version' => $warung->version + 1];

        if (! $active && $warung->status === Warung::STATUS_PUBLISHED) {
            $attributes['status'] = Warung::STATUS_DRAFT;
        }

        $warung->update($attributes);
        Audit::log($active ? 'warung.delivery_enabled_owner' : 'warung.delivery_disabled_owner', $warung);

        return back()->with('success', $active
            ? 'Delivery diaktifkan.'
            : 'Delivery dinonaktifkan. Warung kembali ke draf dan hilang dari publik.');
    }

    public function submitVerification(Warung $warung)
    {
        $this->authorizeWarung($warung);

        $problems = $warung->publicationProblems();

        if (! empty($problems)) {
            return back()->with('error', 'Belum bisa diajukan: '.implode(' ', $problems));
        }

        if ($warung->status === Warung::STATUS_PUBLISHED) {
            return back()->with('success', 'Warung sudah terbit di direktori publik.');
        }

        $warung->update([
            'status' => Warung::STATUS_DRAFT,
            'verification_requested_at' => now(),
            'version' => $warung->version + 1,
        ]);

        Audit::log('warung.verification_requested', $warung);

        return back()->with('success', 'Pengajuan verifikasi dikirim. Admin akan memeriksa sebelum warung tampil publik.');
    }

    public function menus(Warung $warung)
    {
        $this->authorizeWarung($warung);

        $warung->load([
            'menus.availabilities',
            'mealCombinations.riceMenu',
            'mealCombinations.sideMenu',
            'mealCombinations.packageMenu',
        ]);

        return view('pemilik.menu', compact('warung'));
    }

    public function availabilities(Warung $warung)
    {
        $this->authorizeWarung($warung);

        $warung->load('menus.availabilities');
        $now = Carbon::now($warung->timezone);

        $rows = $warung->menus
            ->where('is_active', true)
            ->map(function (Menu $menu) use ($now) {
                return [
                    'menu' => $menu,
                    'current' => $menu->availabilities->first(fn ($record) => $record->isCurrentAt($now)),
                ];
            });

        return view('pemilik.ketersediaan', [
            'warung' => $warung,
            'rows' => $rows,
            'now' => $now,
        ]);
    }

    private function authorizeWarung(Warung $warung): void
    {
        if ($warung->owner_id !== auth()->id()) {
            abort(403, 'Warung ini bukan milik akun Anda.');
        }
    }

    private function syncHours(Warung $warung, Request $request): void
    {
        foreach (OperatingHour::DAYS as $day => $label) {
            $payload = $request->input("hours.$day", []);

            $warung->operatingHours()->updateOrCreate(
                ['day' => $day],
                [
                    'is_24h' => (bool) ($payload['is_24h'] ?? false),
                    'is_closed' => (bool) ($payload['is_closed'] ?? false),
                    'open_time' => $payload['open_time'] ?? null,
                    'close_time' => $payload['close_time'] ?? null,
                ],
            );
        }
    }
}
