<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnalyticsEvent;
use Carbon\Carbon;

class AnalyticsController extends Controller
{
    public function index()
    {
        $since = Carbon::now()->subDays(90);

        $events = AnalyticsEvent::where('created_at', '>=', $since)->get();

        $totals = $events->groupBy('name')->map->count();

        $reasonTotals = $events
            ->where('name', AnalyticsEvent::NO_MATCH)
            ->groupBy('reason_code')
            ->map->count()
            ->sortDesc();

        $bucketTotals = $events
            ->whereNotNull('budget_bucket')
            ->groupBy('budget_bucket')
            ->map->count()
            ->sortKeys();

        $detailSessions = $events
            ->whereIn('name', [AnalyticsEvent::WARUNG_VIEWED, AnalyticsEvent::RECOMMENDATION_SHOWN])
            ->pluck('session_id')
            ->unique();

        $contactSessions = $events
            ->where('name', AnalyticsEvent::WHATSAPP_CLICKED)
            ->pluck('session_id')
            ->unique();

        $contactRate = $detailSessions->count() > 0
            ? round($contactSessions->intersect($detailSessions)->count() / $detailSessions->count() * 100, 1)
            : null;

        $daily = $events
            ->groupBy(fn ($event) => $event->created_at->toDateString())
            ->map->count()
            ->sortKeys();

        return view('admin.analitik.index', [
            'totals' => $totals,
            'reasonTotals' => $reasonTotals,
            'bucketTotals' => $bucketTotals,
            'contactRate' => $contactRate,
            'daily' => $daily,
            'since' => $since,
        ]);
    }
}
