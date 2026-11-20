<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    protected $fillable = [
        'warung_id',
        'menu_name',
        'description',
        'price',
        'menu_type',
        'availability',
        'photo',
        'is_active',
        'status_updated_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'status_updated_at' => 'datetime',
    ];

    public function warung()
    {
        return $this->belongsTo(Warung::class);
    }
}