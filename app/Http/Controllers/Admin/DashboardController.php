<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\DeliveryRule;
use App\Models\Menu;
use App\Models\MenuAvailability;
use App\Models\Warung;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $now = Carbon::now('Asia/Jakarta');

        $warungs = Warung::with(['categories', 'menus.availabilities', 'deliveryRules'])
            ->orderBy('status')
            ->orderBy('name')
            ->get();

        $menus = Menu::with('warung')->where('is_active', true)->get();

        $stats = [
            'total' => $warungs->count(),
            'published' => $warungs->where('status', Warung::STATUS_PUBLISHED)->count(),
            'draft' => $warungs->where('status', Warung::STATUS_DRAFT)->count(),
            'archived' => $warungs->where('status', Warung::STATUS_ARCHIVED)->count(),
            'menu_active' => $menus->count(),
            'menu_sold_out' => 0,
            'menu_stale' => 0,
            'rules_unverified' => DeliveryRule::where('is_served', true)
                ->where(fn ($q) => $q->whereNull('verified_at')->orWhere('verified_at', '<', $now->copy()->subDays(30)))
                ->count(),
        ];

        foreach ($menus as $menu) {
            $current = $menu->availabilities->first(fn (MenuAvailability $record) => $record->isCurrentAt($now));

            if (! $current) {
                $stats['menu_stale']++;
            } elseif ($current->status === MenuAvailability::STATUS_SOLD_OUT) {
                $stats['menu_sold_out']++;
            }
        }

        $categories = \App\Models\Category::withCount('warungs')->orderBy('name')->get();

        return view('admin.dashboard', compact('stats', 'warungs', 'categories', 'now'));
    }

    public function activity()
    {
        $logs = ActivityLog::with('user')->latest()->paginate(50);

        return view('admin.activity', compact('logs'));
    }
}
