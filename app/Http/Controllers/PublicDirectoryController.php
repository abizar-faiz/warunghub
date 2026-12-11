<?php

namespace App\Http\Controllers;

use App\Domain\Analytics;
use App\Domain\Coverage;
use App\Domain\LocationContext;
use App\Domain\WarungSummary;
use App\Models\AnalyticsEvent;
use App\Models\Category;
use App\Models\Menu;
use App\Models\Warung;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PublicDirectoryController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $categorySlug = $request->input('kategori');
        $deliveryType = $request->input('delivery');
        $sort = $request->input('urut');
        $openOnly = $request->boolean('buka');

        $location = LocationContext::resolve($request);
        $area = $location['area'];
        $now = Carbon::now('Asia/Jakarta');

        $query = Warung::with(['categories', 'deliveryRules.location', 'deliveryRules.hours', 'menus.availabilities', 'operatingHours'])
            ->where('status', Warung::STATUS_PUBLISHED)
            ->where('delivery_active', true);

        if ($search !== '') {
            $query->where('name', 'like', '%'.$search.'%');
        }

        if ($categorySlug) {
            $query->whereHas('categories', fn ($q) => $q->where('slug', $categorySlug));
        }

        if ($deliveryType && in_array($deliveryType, ['mandiri', 'pihak_ketiga'], true)) {
            $query->whereHas('deliveryRules', fn ($q) => $q
                ->where('delivery_type', $deliveryType)
                ->where('is_served', true));
        }

        $warungs = $query->orderBy('name')->orderBy('id')->paginate(12)->withQueryString();

        if ($area) {
            $allowed = Coverage::warungsServing($area)->pluck('id')->all();
            $warungs->setCollection(
                $warungs->getCollection()->filter(fn (Warung $warung) => in_array($warung->id, $allowed, true))->values()
            );
        }

        $summaries = $warungs->getCollection()->mapWithKeys(fn (Warung $warung) => [
            $warung->id => WarungSummary::for($warung, $area, $now),
        ]);

        if ($openOnly) {
            $warungs->setCollection(
                $warungs->getCollection()
                    ->filter(fn (Warung $warung) => $summaries[$warung->id]['is_open'])
                    ->values()
            );
        }

        if ($sort === 'termurah') {
            $warungs->setCollection(
                $warungs->getCollection()
                    ->sortBy(fn (Warung $warung) => $summaries[$warung->id]['price_from'] ?? PHP_INT_MAX)
                    ->values()
            );
        }

        $categories = Category::orderBy('name')->get();

        Analytics::record(AnalyticsEvent::SEARCH_SUBMITTED, [
            'matched' => $warungs->total() > 0,
            'location_id' => $area?->id,
        ]);

        if ($categorySlug || $deliveryType) {
            Analytics::record(AnalyticsEvent::FILTER_APPLIED, [
                'location_id' => $area?->id,
            ]);
        }

        return view('public.home', [
            'warungs' => $warungs,
            'summaries' => $summaries,
            'categories' => $categories,
            'search' => $search,
            'categorySlug' => $categorySlug,
            'deliveryType' => $deliveryType,
            'area' => $area,
            'point' => $location['label'],
            'hasPoint' => $location['has_point'],
            'sort' => $sort,
            'openOnly' => $openOnly,
            'now' => $now,
        ]);
    }

    public function show(Request $request, string $slug)
    {
        $warung = Warung::with([
            'categories',
            'location',
            'deliveryRules.hours',
            'deliveryRules.location',
            'operatingHours',
            'menus.availabilities',
            'scheduleExceptions',
        ])->where('slug', $slug)->first();

        if (! $warung || ! $warung->isPubliclyVisible()) {
            abort(404);
        }

        $now = Carbon::now($warung->timezone);

        $location = LocationContext::resolve($request);
        $area = $location['area'];

        $summary = WarungSummary::for($warung, $area, $now);

        $menuRows = $warung->menus
            ->where('is_active', true)
            ->map(function (Menu $menu) use ($now) {
                $record = WarungSummary::currentRecord($menu, $now);

                return [
                    'menu' => $menu,
                    'record' => $record,
                    'status' => $record?->status,
                ];
            })
            ->groupBy(fn (array $row) => $row['menu']->menu_type);

        $servingRules = $warung->deliveryRules->where('is_served', true);

        Analytics::record(AnalyticsEvent::WARUNG_VIEWED, [
            'warung_id' => $warung->id,
            'location_id' => $area?->id,
        ]);

        return view('public.show', [
            'warung' => $warung,
            'summary' => $summary,
            'menuRows' => $menuRows,
            'servingRules' => $servingRules,
            'area' => $area,
            'point' => $location['label'],
            'slots' => RecommendationController::slots($now),
            'now' => $now,
        ]);
    }
}
