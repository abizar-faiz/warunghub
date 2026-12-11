<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnalyticsEvent extends Model
{
    public const SEARCH_SUBMITTED = 'search_submitted';
    public const FILTER_APPLIED = 'filter_applied';
    public const RECOMMENDATION_REQUESTED = 'recommendation_requested';
    public const RECOMMENDATION_SHOWN = 'recommendation_shown';
    public const NO_MATCH = 'no_match';
    public const WARUNG_VIEWED = 'warung_viewed';
    public const WHATSAPP_CLICKED = 'whatsapp_clicked';

    protected $fillable = [
        'name',
        'session_id',
        'warung_id',
        'destination_id',
        'budget_bucket',
        'people',
        'matched',
        'reason_code',
    ];

    protected $casts = [
        'matched' => 'boolean',
    ];
}
