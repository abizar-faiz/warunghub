<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Menu extends Model
{
    public const TYPE_PACKAGE = 'paket';
    public const TYPE_RICE = 'nasi';
    public const TYPE_SIDE = 'lauk';
    public const TYPE_DRINK = 'minuman';
    public const TYPE_SNACK = 'camilan';

    public const TYPES = [
        self::TYPE_PACKAGE,
        self::TYPE_RICE,
        self::TYPE_SIDE,
        self::TYPE_DRINK,
        self::TYPE_SNACK,
    ];

    protected $fillable = [
        'warung_id',
        'name',
        'description',
        'price',
        'menu_type',
        'portion_size',
        'is_one_person_package',
        'photo',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_one_person_package' => 'boolean',
    ];

    public function warung()
    {
        return $this->belongsTo(Warung::class);
    }

    public function availabilities()
    {
        return $this->hasMany(MenuAvailability::class)->orderByDesc('valid_from');
    }

    public function isValidMealComponent(): bool
    {
        return $this->is_active && in_array($this->menu_type, [
            self::TYPE_PACKAGE,
            self::TYPE_RICE,
            self::TYPE_SIDE,
        ], true);
    }
}
