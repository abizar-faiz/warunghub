<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit;
use App\Http\Controllers\Controller;
use App\Models\DeliveryDestination;
use App\Models\Location;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function index()
    {
        $locations = Location::with('parent')->withCount('destinations')->orderBy('type')->orderBy('name')->get();
        $destinations = DeliveryDestination::with('location')->orderBy('name')->get();

        return view('admin.lokasi.index', compact('locations', 'destinations'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:locations,code'],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:kota,kecamatan,kelurahan'],
            'parent_id' => ['nullable', 'exists:locations,id'],
        ]);

        if ($validated['type'] === Location::TYPE_KECAMATAN && ! $validated['parent_id']) {
            return back()->with('error', 'Kecamatan wajib punya kota/kabupaten induk.');
        }

        if ($validated['type'] === Location::TYPE_KELURAHAN && ! $validated['parent_id']) {
            return back()->with('error', 'Kelurahan wajib punya kecamatan induk.');
        }

        $location = Location::create($validated);
        Audit::log('location.created', $location);

        return back()->with('success', 'Wilayah ditambahkan.');
    }

    public function update(Request $request, Location $location)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'parent_id' => ['nullable', 'exists:locations,id'],
        ]);

        $location->update($validated);
        Audit::log('location.updated', $location);

        return back()->with('success', 'Wilayah diperbarui.');
    }

    public function destroy(Location $location)
    {
        if ($location->children()->count() > 0 || $location->destinations()->count() > 0) {
            return back()->with('error', 'Wilayah masih punya turunan atau titik publik. Tangani relasinya dulu.');
        }

        Audit::log('location.deleted', $location);
        $location->delete();

        return back()->with('success', 'Wilayah dihapus.');
    }

    public function storeDestination(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:'.implode(',', DeliveryDestination::TYPES)],
            'location_id' => ['required', 'exists:locations,id'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $destination = DeliveryDestination::create([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'location_id' => $validated['location_id'],
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        Audit::log('destination.created', $destination);

        return back()->with('success', 'Titik tujuan publik ditambahkan.');
    }

    public function updateDestination(Request $request, DeliveryDestination $destination)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:'.implode(',', DeliveryDestination::TYPES)],
            'location_id' => ['required', 'exists:locations,id'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $destination->update([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'location_id' => $validated['location_id'],
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        Audit::log('destination.updated', $destination);

        return back()->with('success', 'Titik tujuan diperbarui.');
    }

    public function destroyDestination(DeliveryDestination $destination)
    {
        if ($destination->rules()->count() > 0) {
            return back()->with('error', 'Titik masih dipakai aturan delivery. Hapus relasinya dulu.');
        }

        Audit::log('destination.deleted', $destination);
        $destination->delete();

        return back()->with('success', 'Titik tujuan dihapus.');
    }
}
