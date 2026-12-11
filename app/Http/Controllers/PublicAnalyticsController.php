<?php

namespace App\Http\Controllers;

use App\Domain\Analytics;
use App\Models\AnalyticsEvent;
use Illuminate\Http\Request;

class PublicAnalyticsController extends Controller
{
    public function whatsappClicked(Request $request)
    {
        Analytics::record(AnalyticsEvent::WHATSAPP_CLICKED, [
            'warung_id' => $request->integer('warung') ?: null,
            'location_id' => $request->integer('area') ?: null,
        ]);

        return response()->noContent();
    }
}
