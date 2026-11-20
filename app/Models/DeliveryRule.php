<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliveryRule extends Model
{
    protected $fillable = [
        'warung_id',
        'max_distance_km',
        'delivery_type',
        'minimum_order',
        'delivery_fee',
        'packaging_fee',
        'is_fee_confirmed',
    ];

    protected $casts = [
        'is_fee_confirmed' => 'boolean',
    ];

    public function warung()
    {
        return $this->belongsTo(Warung::class);
    }
}