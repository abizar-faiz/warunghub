<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit;
use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\MenuAvailability;
use App\Models\Warung;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AvailabilityController extends Controller
{
    public function index(Warung $warung)
    {
        $warung->load(['menus.availabilities']);
        $now = Carbon::now($warung->timezone);

        $rows = $warung->menus
            ->where('is_active', true)
            ->map(function (Menu $menu) use ($now) {
                return [
                    'menu' => $menu,
                    'current' => $menu->availabilities->first(fn ($record) => $record->isCurrentAt($now)),
                    'history' => $menu->availabilities->take(5),
                ];
            });

        return view('admin.ketersediaan.index', compact('warung', 'rows', 'now'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'menu_id' => ['required', 'exists:menus,id'],
            'status' => ['required', 'in:tersedia,habis'],
            'valid_until' => ['nullable', 'date'],
            'source' => ['nullable', 'string', 'max:255'],
        ]);

        $menu = Menu::with('warung')->findOrFail($validated['menu_id']);
        $now = Carbon::now($menu->warung->timezone);

        $validUntil = $validated['valid_until']
            ? Carbon::parse($validated['valid_until'], $menu->warung->timezone)
            : $now->copy()->endOfDay();

        if ($validUntil->lessThanOrEqualTo($now)) {
            return back()->with('error', 'Masa berlaku harus setelah waktu sekarang.');
        }

        $this->guardOverlap($menu, $now, $validUntil);

        $record = MenuAvailability::create([
            'menu_id' => $menu->id,
            'status' => $validated['status'],
            'valid_from' => $now,
            'valid_until' => $validUntil,
            'confirmed_at' => $now,
            'confirmed_by' => auth()->id(),
            'source' => $validated['source'] ?? 'Admin',
        ]);

        $menu->warung->increment('version');
        Audit::log('availability.confirmed', $record);

        return back()->with('success', "Status {$menu->name} dicatat sampai {$validUntil->format('H:i')}.");
    }

    public function bulk(Request $request)
    {
        $validated = $request->validate([
            'menu_ids' => ['required', 'array', 'min:1'],
            'menu_ids.*' => ['exists:menus,id'],
            'status' => ['required', 'in:tersedia,habis'],
            'valid_until' => ['nullable', 'date'],
            'source' => ['nullable', 'string', 'max:255'],
        ]);

        $menus = Menu::with('warung')->whereIn('id', $validated['menu_ids'])->get();
        $count = 0;

        foreach ($menus as $menu) {
            $now = Carbon::now($menu->warung->timezone);
            $validUntil = $validated['valid_until']
                ? Carbon::parse($validated['valid_until'], $menu->warung->timezone)
                : $now->copy()->endOfDay();

            if ($validUntil->lessThanOrEqualTo($now)) {
                continue;
            }

            $record = MenuAvailability::create([
                'menu_id' => $menu->id,
                'status' => $validated['status'],
                'valid_from' => $now,
                'valid_until' => $validUntil,
                'confirmed_at' => $now,
                'confirmed_by' => auth()->id(),
                'source' => $validated['source'] ?? 'Konfirmasi massal admin',
            ]);

            $menu->warung->increment('version');
            Audit::log('availability.confirmed', $record);
            $count++;
        }

        return back()->with('success', "{$count} menu dikonfirmasi. Hanya menu yang benar-benar diperiksa.");
    }

    private function guardOverlap(Menu $menu, Carbon $from, Carbon $until): void
    {
        $overlap = $menu->availabilities()
            ->where('valid_until', '>', $from)
            ->where('valid_from', '<', $until)
            ->exists();

        if ($overlap) {
            $menu->availabilities()
                ->where('valid_from', $from)
                ->where('valid_until', '>=', $from)
                ->update(['valid_until' => $from]);
        }
    }
}
