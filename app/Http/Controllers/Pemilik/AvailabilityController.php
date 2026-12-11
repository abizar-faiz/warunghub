<?php

namespace App\Http\Controllers\Pemilik;

use App\Domain\Audit;
use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\MenuAvailability;
use App\Models\Warung;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AvailabilityController extends Controller
{
    public function store(Request $request, Warung $warung)
    {
        $this->authorizeWarung($warung);

        $validated = $request->validate([
            'menu_id' => ['required', 'exists:menus,id'],
            'status' => ['required', 'in:tersedia,habis'],
            'valid_until' => ['nullable', 'date'],
            'source' => ['nullable', 'string', 'max:255'],
        ]);

        $menu = $warung->menus()->where('id', $validated['menu_id'])->first();

        if (! $menu) {
            abort(403, 'Menu ini bukan milik warung Anda.');
        }

        $now = Carbon::now($warung->timezone);
        $validUntil = ($validated['valid_until'] ?? null)
            ? Carbon::parse($validated['valid_until'], $warung->timezone)
            : $now->copy()->endOfDay();

        if ($validUntil->lessThanOrEqualTo($now)) {
            return back()->with('error', 'Masa berlaku harus setelah waktu sekarang.');
        }

        $record = MenuAvailability::create([
            'menu_id' => $menu->id,
            'status' => $validated['status'],
            'valid_from' => $now,
            'valid_until' => $validUntil,
            'confirmed_at' => $now,
            'confirmed_by' => auth()->id(),
            'source' => $validated['source'] ?? 'Pemilik warung',
        ]);

        $warung->increment('version');
        Audit::log('availability.confirmed_owner', $record);

        return back()->with('success', "Status {$menu->name} dicatat sampai {$validUntil->format('H:i')}.");
    }

    private function authorizeWarung(Warung $warung): void
    {
        if ($warung->owner_id !== auth()->id()) {
            abort(403, 'Warung ini bukan milik akun Anda.');
        }
    }
}
