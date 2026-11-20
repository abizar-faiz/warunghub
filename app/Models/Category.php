<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $fillable = ['category_name'];

    public function warungs()
    {
        return $this->belongsToMany(Warung::class, 'warung_categories');
    }
}