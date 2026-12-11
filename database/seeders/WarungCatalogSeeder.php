<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Location;
use App\Models\Warung;
use Carbon\Carbon;

class WarungCatalogSeeder extends DatabaseSeeder
{
    public function run(): void
    {
        $now = Carbon::now('Asia/Jakarta');

        $kecamatan = Location::where('code', '3273210')->firstOrFail();
        $sukabirus = Location::where('code', '3273210001')->firstOrFail();
        $citeureup = Location::where('code', '3273210002')->firstOrFail();

        $categories = [
            'Aneka Nasi' => ['name' => 'Aneka Nasi', 'slug' => 'aneka-nasi'],
            'Minuman' => ['name' => 'Minuman', 'slug' => 'minuman'],
            'Bakso & Mie' => ['name' => 'Bakso & Mie', 'slug' => 'bakso-mie'],
            'Sate & Geprek' => ['name' => 'Sate & Geprek', 'slug' => 'sate-geprek'],
            'Martabak & Roti' => ['name' => 'Martabak & Roti', 'slug' => 'martabak-roti'],
        ];

        $kategori = [];

        foreach ($categories as $key => $attributes) {
            $kategori[$key] = Category::firstOrCreate(
                ['slug' => $attributes['slug']],
                ['name' => $attributes['name']],
            );
        }

        $photos = [
            'ayam-bakar-sultan' => 'warungs/ayam-bakar-sultan.jpg',
            'warteg-bahari' => 'warungs/warteg-bahari.jpg',
            'kopi-kos-senja' => 'warungs/kopi-kos-senja.jpg',
        ];

        foreach ($photos as $slug => $photo) {
            if (file_exists(storage_path('app/public/'.$photo))) {
                Warung::where('slug', $slug)->whereNull('photo')->update(['photo' => $photo]);
            }
        }

        $this->extraWarungs($now, $kecamatan, $sukabirus, $citeureup, $kategori);
    }
}
