<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MealCombination extends Model
{
    public const TYPE_PACKAGE = 'package';
    public const TYPE_PAIR = 'pair';

    protected $fillable = [
        'warung_id',
        'type',
        'rice_menu_id',
        'side_menu_id',
        'package_menu_id',
    ];

    public function warung()
    {
        return $this->belongsTo(Warung::class);
    }

    public function riceMenu()
    {
        return $this->belongsTo(Menu::class, 'rice_menu_id');
    }

    public function sideMenu()
    {
        return $this->belongsTo(Menu::class, 'side_menu_id');
    }

    public function packageMenu()
    {
        return $this->belongsTo(Menu::class, 'package_menu_id');
    }

    public function menus()
    {
        return collect([
            'package' => $this->type === self::TYPE_PACKAGE ? $this->packageMenu : null,
            'rice' => $this->type === self::TYPE_PAIR ? $this->riceMenu : null,
            'side' => $this->type === self::TYPE_PAIR ? $this->sideMenu : null,
        ])->filter();
    }

    public function key(): string
    {
        return $this->type === self::TYPE_PACKAGE
            ? 'p'.$this->package_menu_id
            : 'r'.$this->rice_menu_id.'s'.$this->side_menu_id;
    }
}
