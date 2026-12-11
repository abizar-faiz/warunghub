<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliveryRule extends Model
{
    public const FEE_FREE = 'free';
    public const FEE_FIXED = 'fixed';
    public const FEE_CONFIRM = 'confirm';

    public const TYPES = ['mandiri', 'pihak_ketiga'];

    protected $fillable = [
        'warung_id',
        'target_type',
        'location_id',
        'destination_id',
        'delivery_type',
        'is_served',
        'minimum_subtotal',
        'delivery_fee_type',
        'delivery_fee',
        'packaging_fee_per_person',
        'packaging_fee_confirmed',
        'order_fee',
        'order_fee_confirmed',
        'verified_at',
        'verified_by',
        'note',
    ];

    protected $casts = [
        'is_served' => 'boolean',
        'packaging_fee_confirmed' => 'boolean',
        'order_fee_confirmed' => 'boolean',
        'verified_at' => 'datetime',
    ];

    public function warung()
    {
        return $this->belongsTo(Warung::class);
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function destination()
    {
        return $this->belongsTo(DeliveryDestination::class);
    }

    public function hours()
    {
        return $this->hasMany(DeliveryHour::class)->orderBy('day');
    }

    public function exceptions()
    {
        return $this->hasMany(ScheduleException::class);
    }

    public function verifiedBy()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function isVerified(): bool
    {
        return $this->verified_at !== null
            && $this->verified_at->greaterThanOrEqualTo(now()->subDays(30));
    }

    public function deliveryFeeKnown(): bool
    {
        return $this->delivery_fee_type !== self::FEE_CONFIRM;
    }

    public function deliveryFeeAmount(): int
    {
        return $this->delivery_fee_type === self::FEE_FIXED ? (int) $this->delivery_fee : 0;
    }

    public function packagingFeeKnown(): bool
    {
        return $this->packaging_fee_per_person > 0 || $this->packaging_fee_confirmed;
    }

    public function orderFeeKnown(): bool
    {
        return $this->order_fee > 0 || $this->order_fee_confirmed;
    }

    public function feesKnown(): bool
    {
        return $this->deliveryFeeKnown()
            && $this->packagingFeeKnown()
            && $this->orderFeeKnown();
    }
}
