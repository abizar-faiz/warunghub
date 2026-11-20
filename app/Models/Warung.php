<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Warung extends Model
{
    protected $fillable = [
        'owner_id',
        'warung_name',
        'description',
        'address',
        'latitude',
        'longitude',
        'whatsapp',
        'photo',
        'status',
        'delivery_active',
    ];

    protected $casts = [
        'delivery_active' => 'boolean',
    ];

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function categories()
    {
        return $this->belongsToMany(Category::class, 'warung_categories');
    }

    public function menus()
    {
        return $this->hasMany(Menu::class);
    }

    public function deliveryRules()
    {
        return $this->hasMany(DeliveryRule::class);
    }

    public function operatingHours()
    {
        return $this->hasMany(OperatingHour::class);
    }
}