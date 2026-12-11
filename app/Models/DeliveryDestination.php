<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliveryDestination extends Model
{
    public const TYPES = ['kos', 'kampus', 'kantor', 'lainnya'];

    protected $fillable = ['name', 'type', 'location_id', 'is_active', 'latitude', 'longitude'];

    protected $casts = [
        'is_active' => 'boolean',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function rules()
    {
        return $this->hasMany(DeliveryRule::class);
    }

    public function hasCoordinates(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            'kos' => 'Kos',
            'kampus' => 'Kampus',
            'kantor' => 'Kantor',
            default => 'Lainnya',
        };
    }
}
