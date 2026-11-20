<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\User;
use App\Models\Warung;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Buat Akun Administrator
        User::create([
            'name' => 'Admin WarungHub',
            'email' => 'admin@warunghub.id',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        // 2. Buat Akun Pemilik Warung Contoh
        $owner = User::create([
            'name' => 'Pemilik Ayam Bakar Sultan',
            'email' => 'owner@warunghub.id',
            'password' => Hash::make('password123'),
            'role' => 'owner',
            'email_verified_at' => now(),
        ]);

        // 3. Buat Master Kategori Makanan
        $catAyam = Category::create(['category_name' => 'Ayam & Bebek']);
        $catNasi = Category::create(['category_name' => 'Aneka Nasi']);
        $catMinuman = Category::create(['category_name' => 'Minuman']);
        Category::create(['category_name' => 'Camilan & Gorengan']);
        Category::create(['category_name' => 'Mie & Bakso']);

        // 4. Buat 1 Warung Contoh (Sudah Berstatus Published)
        $warung = Warung::create([
            'owner_id' => $owner->id,
            'warung_name' => 'Ayam Bakar Sultan Sukabirus',
            'description' => 'Spesialis ayam bakar madu, sambal dadak, dan lalapan segar untuk mahasiswa.',
            'address' => 'Jl. Sukabirus No. 45, Citeureup, Kec. Dayeuhkolot, Bandung',
            'latitude' => -6.97420000,
            'longitude' => 107.63110000,
            'whatsapp' => '6281234567890',
            'status' => 'published',
            'delivery_active' => true,
        ]);

        // Hubungkan warung dengan kategori
        $warung->categories()->attach([$catAyam->id, $catNasi->id, $catMinuman->id]);

        // Tambahkan aturan delivery (radius 3 km, ongkir Rp3.000, min order Rp15.000)
        $warung->deliveryRules()->create([
            'max_distance_km' => 3.00,
            'delivery_type' => 'mandiri',
            'minimum_order' => 15000,
            'delivery_fee' => 3000,
            'packaging_fee' => 0,
            'is_fee_confirmed' => true,
        ]);

        // Tambahkan daftar menu
        $warung->menus()->createMany([
            [
                'menu_name' => 'Paket Ayam Bakar Madu + Nasi',
                'description' => 'Ayam bakar paha/dada lengkap dengan nasi hangat, tahu, tempe, dan sambal.',
                'price' => 16000,
                'menu_type' => 'paket',
                'availability' => 'tersedia',
                'is_active' => true,
                'status_updated_at' => now(),
            ],
            [
                'menu_name' => 'Es Teh Manis Jumbo',
                'description' => 'Teh melati dingin ukuran cup besar.',
                'price' => 4000,
                'menu_type' => 'minuman',
                'availability' => 'tersedia',
                'is_active' => true,
                'status_updated_at' => now(),
            ],
        ]);

        // Tambahkan jadwal operasional Senin - Minggu
        $days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
        foreach ($days as $day) {
            $warung->operatingHours()->create([
                'day' => $day,
                'open_time' => '10:00:00',
                'close_time' => '21:30:00',
                'is_closed' => false,
            ]);
        }
    }
}