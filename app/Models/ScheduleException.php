<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ScheduleException extends Model
{
    protected $fillable = [
        'warung_id',
        'delivery_rule_id',
        'date',
        'is_closed',
        'open_time',
        'close_time',
        'note',
    ];

    protected $casts = [
        'date' => 'date',
        'is_closed' => 'boolean',
    ];

    public function warung()
    {
        return $this->belongsTo(Warung::class);
    }

    public function rule()
    {
        return $this->belongsTo(DeliveryRule::class, 'delivery_rule_id');
    }
}
