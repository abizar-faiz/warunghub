<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Location extends Model
{
    public const TYPE_KOTA = 'kota';
    public const TYPE_KECAMATAN = 'kecamatan';
    public const TYPE_KELURAHAN = 'kelurahan';

    protected $fillable = ['code', 'name', 'type', 'parent_id', 'latitude', 'longitude', 'radius_km'];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'radius_km' => 'float',
    ];

    public function parent()
    {
        return $this->belongsTo(Location::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Location::class, 'parent_id');
    }

    public function destinations()
    {
        return $this->hasMany(DeliveryDestination::class);
    }

    public function depth(): int
    {
        return match ($this->type) {
            self::TYPE_KELURAHAN => 3,
            self::TYPE_KECAMATAN => 2,
            default => 1,
        };
    }

    public function ancestry(): array
    {
        $chain = [$this];
        $current = $this;

        while ($current->parent) {
            $current = $current->parent;
            $chain[] = $current;
        }

        return $chain;
    }

    public function hasGeofence(): bool
    {
        return $this->latitude !== null && $this->longitude !== null && $this->radius_km !== null;
    }

    public function label(): string
    {
        $parent = $this->parent?->name;

        return $parent ? $this->name.', '.$parent : $this->name;
    }
}
