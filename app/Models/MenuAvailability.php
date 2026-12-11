<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MenuAvailability extends Model
{
    public const STATUS_AVAILABLE = 'tersedia';
    public const STATUS_SOLD_OUT = 'habis';

    protected $fillable = [
        'menu_id',
        'status',
        'valid_from',
        'valid_until',
        'confirmed_at',
        'confirmed_by',
        'source',
    ];

    protected $casts = [
        'valid_from' => 'datetime',
        'valid_until' => 'datetime',
        'confirmed_at' => 'datetime',
    ];

    public function menu()
    {
        return $this->belongsTo(Menu::class);
    }

    public function confirmedBy()
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function isCurrentAt(\Carbon\CarbonInterface $moment): bool
    {
        return $moment->greaterThanOrEqualTo($this->valid_from)
            && $moment->lessThan($this->valid_until);
    }
}
