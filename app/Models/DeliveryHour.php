<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliveryHour extends Model
{
    protected $fillable = [
        'delivery_rule_id',
        'day',
        'is_24h',
        'is_closed',
        'open_time',
        'close_time',
    ];

    protected $casts = [
        'is_24h' => 'boolean',
        'is_closed' => 'boolean',
    ];

    public function rule()
    {
        return $this->belongsTo(DeliveryRule::class, 'delivery_rule_id');
    }
}
