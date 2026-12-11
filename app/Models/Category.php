<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Category extends Model
{
    protected $fillable = ['name', 'slug'];

    public static function slugify(string $name, int $ignoreId = 0): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $counter = 1;

        while (self::where('slug', $slug)->where('id', '!=', $ignoreId)->exists()) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }

    public function warungs()
    {
        return $this->belongsToMany(Warung::class, 'warung_categories');
    }
}
