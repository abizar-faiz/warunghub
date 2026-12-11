<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit;
use App\Http\Controllers\Controller;
use App\Models\MealCombination;
use App\Models\Menu;
use App\Models\Warung;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MenuController extends Controller
{
    public function index(Warung $warung)
    {
        $warung->load(['menus.availabilities', 'mealCombinations.riceMenu', 'mealCombinations.sideMenu', 'mealCombinations.packageMenu']);

        return view('admin.menu.index', compact('warung'));
    }

    public function store(Request $request, Warung $warung)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'integer', 'min:1'],
            'menu_type' => ['required', 'in:'.implode(',', Menu::TYPES)],
            'portion_size' => ['nullable', 'string', 'max:50'],
            'is_one_person_package' => ['nullable', 'boolean'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        if ($request->hasFile('photo')) {
            $validated['photo'] = $request->file('photo')->store('menus', 'public');
        }

        $validated['warung_id'] = $warung->id;
        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['is_one_person_package'] = $request->boolean('is_one_person_package')
            || $validated['menu_type'] === Menu::TYPE_PACKAGE;

        $menu = Menu::create($validated);
        $warung->increment('version');

        Audit::log('menu.created', $menu);

        return back()->with('success', "Menu {$menu->name} ditambahkan.");
    }

    public function update(Request $request, Menu $menu)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'integer', 'min:1'],
            'menu_type' => ['required', 'in:'.implode(',', Menu::TYPES)],
            'portion_size' => ['nullable', 'string', 'max:50'],
            'is_one_person_package' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $activeAfterUpdate = $request->boolean('is_active', true);

        if (! $activeAfterUpdate && $menu->is_active && $menu->warung->status === Warung::STATUS_PUBLISHED) {
            $activeSiblings = $menu->warung->menus()->where('is_active', true)->where('id', '!=', $menu->id)->count();

            if ($activeSiblings === 0) {
                return back()->with('error', 'Menu aktif terakhir tidak dapat dinonaktifkan dari warung terbit. Kembalikan warung ke draf dulu.');
            }
        }

        if ($request->hasFile('photo')) {
            if ($menu->photo) {
                Storage::disk('public')->delete($menu->photo);
            }
            $validated['photo'] = $request->file('photo')->store('menus', 'public');
        }

        $validated['is_active'] = $activeAfterUpdate;

        if ($validated['menu_type'] === Menu::TYPE_PACKAGE) {
            $validated['is_one_person_package'] = true;
        }

        $menu->update($validated);

        if (! $menu->is_active) {
            $menu->warung->mealCombinations()
                ->where('rice_menu_id', $menu->id)
                ->orWhere('side_menu_id', $menu->id)
                ->orWhere('package_menu_id', $menu->id)
                ->delete();
        }

        $menu->warung->increment('version');

        Audit::log('menu.updated', $menu);

        return back()->with('success', 'Menu diperbarui.');
    }

    public function destroy(Menu $menu)
    {
        $warung = $menu->warung;

        if ($menu->is_active && $warung->status === Warung::STATUS_PUBLISHED) {
            $activeSiblings = $warung->menus()->where('is_active', true)->where('id', '!=', $menu->id)->count();

            if ($activeSiblings === 0) {
                return back()->with('error', 'Menu aktif terakhir tidak dapat dihapus dari warung terbit. Kembalikan warung ke draf dulu.');
            }
        }

        $warung->mealCombinations()
            ->where('rice_menu_id', $menu->id)
            ->orWhere('side_menu_id', $menu->id)
            ->orWhere('package_menu_id', $menu->id)
            ->delete();

        if ($menu->photo) {
            Storage::disk('public')->delete($menu->photo);
        }

        Audit::log('menu.deleted', $menu);
        $menu->delete();
        $warung->increment('version');

        return back()->with('success', 'Menu dihapus.');
    }

    public function storeCombination(Request $request, Warung $warung)
    {
        $validated = $request->validate([
            'type' => ['required', 'in:package,pair'],
            'package_menu_id' => ['nullable', 'exists:menus,id'],
            'rice_menu_id' => ['nullable', 'exists:menus,id'],
            'side_menu_id' => ['nullable', 'exists:menus,id'],
        ]);

        $menuIds = array_filter([
            $validated['package_menu_id'] ?? null,
            $validated['rice_menu_id'] ?? null,
            $validated['side_menu_id'] ?? null,
        ]);

        if ($menuIds !== [] && Menu::whereIn('id', $menuIds)->where('warung_id', '!=', $warung->id)->exists()) {
            return back()->with('error', 'Semua komponen kombinasi wajib milik warung yang sama.');
        }

        if ($validated['type'] === MealCombination::TYPE_PACKAGE && ! $validated['package_menu_id']) {
            return back()->with('error', 'Paket satu orang wajib memilih satu menu paket.');
        }

        if ($validated['type'] === MealCombination::TYPE_PAIR && (! $validated['rice_menu_id'] || ! $validated['side_menu_id'])) {
            return back()->with('error', 'Kombinasi nasi-lauk wajib memilih satu nasi dan satu lauk.');
        }

        if ($validated['type'] === MealCombination::TYPE_PACKAGE) {
            $validated['rice_menu_id'] = null;
            $validated['side_menu_id'] = null;
        } else {
            $validated['package_menu_id'] = null;
        }

        $combination = MealCombination::firstOrCreate([
            'warung_id' => $warung->id,
            'type' => $validated['type'],
            'rice_menu_id' => $validated['rice_menu_id'],
            'side_menu_id' => $validated['side_menu_id'],
            'package_menu_id' => $validated['package_menu_id'],
        ]);

        $warung->increment('version');
        Audit::log('combination.created', $combination);

        return back()->with('success', 'Kombinasi menu disimpan.');
    }

    public function destroyCombination(MealCombination $combination)
    {
        $combination->warung->increment('version');
        Audit::log('combination.deleted', $combination);
        $combination->delete();

        return back()->with('success', 'Kombinasi dihapus.');
    }
}
