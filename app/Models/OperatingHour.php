<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OperatingHour extends Model
{
    public const DAYS = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];

    protected $fillable = [
        'warung_id',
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

    public function warung()
    {
        return $this->belongsTo(Warung::class);
    }

    public function dayLabel(): string
    {
        return self::DAYS[$this->day] ?? '-';
    }
}
