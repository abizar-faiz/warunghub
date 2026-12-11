<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\DeliveryDestination;
use App\Models\DeliveryRule;
use App\Models\Location;
use App\Models\ScheduleException;
use App\Models\Warung;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class WarungController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->input('status');
        $search = trim((string) $request->input('search', ''));

        $warungs = Warung::with(['categories', 'menus', 'deliveryRules'])
            ->when($search !== '', fn ($q) => $q->where('name', 'like', '%'.$search.'%'))
            ->when($status && in_array($status, [Warung::STATUS_DRAFT, Warung::STATUS_PUBLISHED, Warung::STATUS_ARCHIVED], true), fn ($q) => $q->where('status', $status))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.warung.index', compact('warungs', 'status', 'search'));
    }

    public function create()
    {
        return view('admin.warung.form', [
            'warung' => new Warung(['timezone' => 'Asia/Jakarta', 'status' => Warung::STATUS_DRAFT]),
            'categories' => Category::orderBy('name')->get(),
            'locations' => Location::orderBy('type')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validatePayload($request);
        $validated['slug'] = Warung::slugify($validated['name']);
        $validated['whatsapp'] = (new Warung())->normalizeWhatsapp($validated['whatsapp']);

        $warung = Warung::create($validated);
        $warung->categories()->sync($request->input('categories', []));

        Audit::log('warung.created', $warung);

        return redirect()
            ->route('admin.warung.edit', $warung)
            ->with('success', 'Draf warung dibuat. Lengkapi menu, cakupan, dan jadwal sebelum terbit.');
    }

    public function edit(Warung $warung)
    {
        $warung->load(['categories', 'deliveryRules.hours', 'deliveryRules.destination', 'deliveryRules.location', 'operatingHours', 'scheduleExceptions']);

        return view('admin.warung.form', [
            'warung' => $warung,
            'categories' => Category::orderBy('name')->get(),
            'locations' => Location::orderBy('type')->orderBy('name')->get(),
            'destinations' => DeliveryDestination::with('location')->orderBy('name')->get(),
            'problems' => $warung->publicationProblems(),
        ]);
    }

    public function update(Request $request, Warung $warung)
    {
        if ((int) $request->input('version') !== (int) $warung->version) {
            return back()->with('error', 'Data warung sudah berubah sejak form dibuka. Muat ulang halaman sebelum menyimpan.');
        }

        $validated = $this->validatePayload($request);
        $validated['whatsapp'] = $warung->normalizeWhatsapp($validated['whatsapp']);

        if ($validated['name'] !== $warung->name) {
            $validated['slug'] = Warung::slugify($validated['name'], $warung->id);
        }

        if ($request->hasFile('photo')) {
            if ($warung->photo) {
                Storage::disk('public')->delete($warung->photo);
            }
            $validated['photo'] = $request->file('photo')->store('warungs', 'public');
        }

        $validated['version'] = $warung->version + 1;
        $warung->update($validated);
        $warung->categories()->sync($request->input('categories', []));

        $this->syncHours($warung, $request);
        $this->syncExceptions($warung, $request);

        Audit::log('warung.updated', $warung, null, $validated['version']);

        return back()->with('success', 'Data warung diperbarui.');
    }

    public function publish(Warung $warung)
    {
        $problems = $warung->publicationProblems();

        if (! empty($problems)) {
            return back()->with('error', 'Warung belum bisa terbit: '.implode(' ', $problems));
        }

        $warung->update([
            'status' => Warung::STATUS_PUBLISHED,
            'verified_at' => now(),
            'version' => $warung->version + 1,
        ]);

        Audit::log('warung.published', $warung);

        return back()->with('success', 'Warung terbit dan tampil di direktori publik.');
    }

    public function toDraft(Warung $warung)
    {
        $warung->update(['status' => Warung::STATUS_DRAFT, 'version' => $warung->version + 1]);
        Audit::log('warung.unpublished', $warung);

        return back()->with('success', 'Warung dikembalikan ke draf dan hilang dari publik.');
    }

    public function archive(Warung $warung)
    {
        $warung->update(['status' => Warung::STATUS_ARCHIVED, 'version' => $warung->version + 1]);
        Audit::log('warung.archived', $warung);

        return back()->with('success', 'Warung diarsipkan dan tidak tampil di publik.');
    }

    public function restore(Warung $warung)
    {
        $warung->update(['status' => Warung::STATUS_DRAFT, 'version' => $warung->version + 1]);
        Audit::log('warung.restored', $warung);

        return back()->with('success', 'Warung dipulihkan sebagai draf.');
    }

    public function toggleDelivery(Request $request, Warung $warung)
    {
        $active = $request->boolean('delivery_active');
        $attributes = ['delivery_active' => $active, 'version' => $warung->version + 1];

        if (! $active && $warung->status === Warung::STATUS_PUBLISHED) {
            $attributes['status'] = Warung::STATUS_DRAFT;
        }

        $warung->update($attributes);
        Audit::log($active ? 'warung.delivery_enabled' : 'warung.delivery_disabled', $warung);

        return back()->with('success', $active
            ? 'Delivery diaktifkan.'
            : 'Delivery dinonaktifkan. Warung dikembalikan ke draf dan hilang dari publik.');
    }

    public function destroy(Request $request, Warung $warung)
    {
        if ($warung->status !== Warung::STATUS_ARCHIVED) {
            return back()->with('error', 'Hanya warung berstatus arsip yang dapat dihapus permanen.');
        }

        if ($request->input('confirm_name') !== $warung->name) {
            return back()->with('error', 'Konfirmasi nama warung tidak cocok. Penghapusan dibatalkan.');
        }

        $warung->menus()->delete();
        $warung->deliveryRules()->delete();
        $warung->scheduleExceptions()->delete();
        $warung->categories()->detach();

        if ($warung->photo) {
            Storage::disk('public')->delete($warung->photo);
        }

        Audit::log('warung.deleted', $warung);
        $warung->delete();

        return redirect()->route('admin.warung.index')->with('success', 'Warung arsip dihapus permanen.');
    }

    private function validatePayload(Request $request): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'address' => ['required', 'string'],
            'location_id' => ['required', 'exists:locations,id'],
            'timezone' => ['required', 'timezone'],
            'whatsapp' => ['required', 'string', 'max:20'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];

        foreach (range(1, 7) as $day) {
            $rules["hours.$day.open_time"] = ['nullable', 'date_format:H:i'];
            $rules["hours.$day.close_time"] = ['nullable', 'date_format:H:i'];
        }

        return $request->validate($rules) + [
            'delivery_active' => $request->boolean('delivery_active'),
        ];
    }

    private function syncHours(Warung $warung, Request $request): void
    {
        foreach (range(1, 7) as $day) {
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

    private function syncExceptions(Warung $warung, Request $request): void
    {
        $exceptions = $request->input('exceptions', []);

        $warung->scheduleExceptions()->whereNull('delivery_rule_id')->delete();

        foreach ($exceptions as $exception) {
            if (blank($exception['date'] ?? null)) {
                continue;
            }

            ScheduleException::create([
                'warung_id' => $warung->id,
                'date' => $exception['date'],
                'is_closed' => (bool) ($exception['is_closed'] ?? true),
                'open_time' => $exception['open_time'] ?? null,
                'close_time' => $exception['close_time'] ?? null,
                'note' => $exception['note'] ?? null,
            ]);
        }
    }
}
