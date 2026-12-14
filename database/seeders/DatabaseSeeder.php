<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\DeliveryDestination;
use App\Models\DeliveryHour;
use App\Models\DeliveryRule;
use App\Models\Location;
use App\Models\MealCombination;
use App\Models\Menu;
use App\Models\MenuAvailability;
use App\Models\OperatingHour;
use App\Models\User;
use App\Models\Warung;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('DatabaseSeeder berisi data demo dan tidak dijalankan di production. Buat admin dengan: php artisan warunghub:create-admin');

            return;
        }

        $now = Carbon::now('Asia/Jakarta');

        User::create([
            'name' => 'Admin Warunghub',
            'email' => 'admin@warunghub.id',
            'password' => Hash::make('password'),
            'role' => User::ROLE_ADMIN,
            'email_verified_at' => $now,
        ]);

        User::create([
            'name' => 'Pemilik Ayam Bakar Sultan',
            'email' => 'pemilik@warunghub.id',
            'password' => Hash::make('password'),
            'role' => User::ROLE_OWNER,
            'email_verified_at' => $now,
        ]);

        $kota = Location::create(['code' => '3273', 'name' => 'Kota Bandung', 'type' => Location::TYPE_KOTA]);
        $kecamatan = Location::create([
            'code' => '3273210',
            'name' => 'Dayeuhkolot',
            'type' => Location::TYPE_KECAMATAN,
            'parent_id' => $kota->id,
        ]);
        $sukabirus = Location::create([
            'code' => '3273210001',
            'name' => 'Sukabirus',
            'type' => Location::TYPE_KELURAHAN,
            'parent_id' => $kecamatan->id,
            'latitude' => -6.97580000,
            'longitude' => 107.63200000,
            'radius_km' => 1.50,
        ]);
        $citeureup = Location::create([
            'code' => '3273210002',
            'name' => 'Citeureup',
            'type' => Location::TYPE_KELURAHAN,
            'parent_id' => $kecamatan->id,
            'latitude' => -6.97250000,
            'longitude' => 107.63000000,
            'radius_km' => 2.00,
        ]);

        $kos = DeliveryDestination::create([
            'name' => 'Kos Sukabirus Blok C',
            'type' => 'kos',
            'location_id' => $kecamatan->children()->where('name', 'Sukabirus')->first()->id,
            'latitude' => -6.97550000,
            'longitude' => 107.63180000,
        ]);
        $kampus = DeliveryDestination::create([
            'name' => 'GKU Telkom University',
            'type' => 'kampus',
            'location_id' => $kecamatan->children()->where('name', 'Citeureup')->first()->id,
            'latitude' => -6.97300000,
            'longitude' => 107.63030000,
        ]);
        DeliveryDestination::create([
            'name' => 'Kantor Kecamatan Dayeuhkolot',
            'type' => 'kantor',
            'location_id' => $kecamatan->id,
            'latitude' => -6.97720000,
            'longitude' => 107.63340000,
        ]);

        $kategori = [
            'Ayam & Bebek' => Category::create(['name' => 'Ayam & Bebek', 'slug' => 'ayam-bebek']),
            'Aneka Nasi' => Category::create(['name' => 'Aneka Nasi', 'slug' => 'aneka-nasi']),
            'Minuman' => Category::create(['name' => 'Minuman', 'slug' => 'minuman']),
            'Bakso & Mie' => Category::create(['name' => 'Bakso & Mie', 'slug' => 'bakso-mie']),
            'Sate & Geprek' => Category::create(['name' => 'Sate & Geprek', 'slug' => 'sate-geprek']),
            'Martabak & Roti' => Category::create(['name' => 'Martabak & Roti', 'slug' => 'martabak-roti']),
        ];

        $this->sultan($now, $kecamatan, $sukabirus, $kategori);
        $this->warteg($now, $kecamatan, $kategori);
        $this->kopi($now, $kecamatan, $citeureup, $kategori);
        $this->extraWarungs($now, $kecamatan, $sukabirus, $citeureup, $kategori);
    }

    private function sultan(Carbon $now, Location $kecamatan, Location $sukabirus, array $kategori): void
    {
        $warung = Warung::create([
            'owner_id' => User::where('email', 'pemilik@warunghub.id')->value('id'),
            'name' => 'Ayam Bakar Sultan',
            'slug' => 'ayam-bakar-sultan',
            'description' => 'Ayam bakar madu dengan sambal dadak dan lalapan, porsi mahasiswa.',
            'address' => 'Jl. Sukabirus No. 45, Dayeuhkolot',
            'location_id' => $kecamatan->id,
            'timezone' => 'Asia/Jakarta',
            'whatsapp' => '6281234567890',
            'photo' => $this->photoPath('warungs/ayam-bakar-sultan.jpg'),
            'status' => Warung::STATUS_PUBLISHED,
            'delivery_active' => true,
            'verified_at' => $now,
        ]);

        $warung->categories()->sync([$kategori['Ayam & Bebek']->id, $kategori['Aneka Nasi']->id]);
        $this->weekHours($warung, '10:00', '21:30');

        $rule = DeliveryRule::create([
            'warung_id' => $warung->id,
            'target_type' => 'location',
            'location_id' => $sukabirus->id,
            'delivery_type' => 'mandiri',
            'is_served' => true,
            'minimum_subtotal' => 10000,
            'delivery_fee_type' => DeliveryRule::FEE_FIXED,
            'delivery_fee' => 3000,
            'packaging_fee_per_person' => 1000,
            'packaging_fee_confirmed' => true,
            'order_fee' => 0,
            'order_fee_confirmed' => true,
            'verified_at' => $now->copy()->subDays(3),
            'verified_by' => User::where('email', 'admin@warunghub.id')->value('id'),
        ]);

        $this->weekHours($rule, '10:00', '21:00');

        $paket = Menu::create([
            'warung_id' => $warung->id,
            'name' => 'Paket Nasi Ayam Bakar',
            'description' => 'Satu porsi nasi, ayam bakar, tahu tempe, dan sambal.',
            'price' => 16000,
            'menu_type' => Menu::TYPE_PACKAGE,
            'portion_size' => '1 porsi',
            'is_one_person_package' => true,
            'sort_order' => 1,
        ]);

        $nasi = Menu::create([
            'warung_id' => $warung->id,
            'name' => 'Nasi Putih',
            'price' => 5000,
            'menu_type' => Menu::TYPE_RICE,
            'sort_order' => 2,
        ]);

        $lauk = Menu::create([
            'warung_id' => $warung->id,
            'name' => 'Ayam Bakar Paha',
            'price' => 12000,
            'menu_type' => Menu::TYPE_SIDE,
            'sort_order' => 3,
        ]);

        $teh = Menu::create([
            'warung_id' => $warung->id,
            'name' => 'Es Teh Manis',
            'price' => 4000,
            'menu_type' => Menu::TYPE_DRINK,
            'sort_order' => 4,
        ]);

        MealCombination::create([
            'warung_id' => $warung->id,
            'type' => MealCombination::TYPE_PACKAGE,
            'package_menu_id' => $paket->id,
        ]);

        MealCombination::create([
            'warung_id' => $warung->id,
            'type' => MealCombination::TYPE_PAIR,
            'rice_menu_id' => $nasi->id,
            'side_menu_id' => $lauk->id,
        ]);

        foreach ([$paket, $nasi, $lauk, $teh] as $menu) {
            MenuAvailability::create([
                'menu_id' => $menu->id,
                'status' => MenuAvailability::STATUS_AVAILABLE,
                'valid_from' => $now->copy()->startOfDay(),
                'valid_until' => $now->copy()->endOfDay(),
                'confirmed_at' => $now->copy()->subHours(2),
                'source' => 'WhatsApp pemilik',
            ]);
        }
    }

    private function warteg(Carbon $now, Location $kecamatan, array $kategori): void
    {
        $warung = Warung::create([
            'name' => 'Warteg Bahari',
            'slug' => 'warteg-bahari',
            'description' => 'Masakan rumahan harian, harga per porsi bersahabat.',
            'address' => 'Jl. Citeureup Raya No. 8, Dayeuhkolot',
            'location_id' => $kecamatan->id,
            'timezone' => 'Asia/Jakarta',
            'whatsapp' => '6285712340099',
            'photo' => $this->photoPath('warungs/warteg-bahari.jpg'),
            'status' => Warung::STATUS_PUBLISHED,
            'delivery_active' => true,
            'verified_at' => $now,
        ]);

        $warung->categories()->sync([$kategori['Aneka Nasi']->id]);
        $this->weekHours($warung, '07:00', '20:00');

        $rule = DeliveryRule::create([
            'warung_id' => $warung->id,
            'target_type' => 'location',
            'location_id' => $kecamatan->id,
            'delivery_type' => 'mandiri',
            'is_served' => true,
            'minimum_subtotal' => 10000,
            'delivery_fee_type' => DeliveryRule::FEE_CONFIRM,
            'delivery_fee' => 0,
            'packaging_fee_per_person' => 0,
            'packaging_fee_confirmed' => false,
            'order_fee' => 0,
            'order_fee_confirmed' => false,
            'verified_at' => $now->copy()->subDays(2),
        ]);

        $this->weekHours($rule, '07:00', '19:30');

        $nasi = Menu::create([
            'warung_id' => $warung->id,
            'name' => 'Nasi Campur Rumahan',
            'price' => 9000,
            'menu_type' => Menu::TYPE_PACKAGE,
            'portion_size' => '1 porsi',
            'is_one_person_package' => true,
        ]);

        MealCombination::create([
            'warung_id' => $warung->id,
            'type' => MealCombination::TYPE_PACKAGE,
            'package_menu_id' => $nasi->id,
        ]);

        MenuAvailability::create([
            'menu_id' => $nasi->id,
            'status' => MenuAvailability::STATUS_AVAILABLE,
            'valid_from' => $now->copy()->startOfDay(),
            'valid_until' => $now->copy()->endOfDay(),
            'confirmed_at' => $now->copy()->subHours(5),
            'source' => 'WhatsApp pemilik',
        ]);
    }

    private function kopi(Carbon $now, Location $kecamatan, Location $citeureup, array $kategori): void
    {
        $warung = Warung::create([
            'name' => 'Kopi Kos Senja',
            'slug' => 'kopi-kos-senja',
            'description' => 'Kopi susu dan camilan sore untuk area kampus.',
            'address' => 'Jl. Telekomunikasi Blok D',
            'location_id' => $kecamatan->id,
            'timezone' => 'Asia/Jakarta',
            'whatsapp' => '6281299887766',
            'photo' => $this->photoPath('warungs/kopi-kos-senja.jpg'),
            'status' => Warung::STATUS_DRAFT,
            'delivery_active' => true,
        ]);

        $warung->categories()->sync([$kategori['Minuman']->id]);
        $this->weekHours($warung, '13:00', '23:00');

        $rule = DeliveryRule::create([
            'warung_id' => $warung->id,
            'target_type' => 'location',
            'location_id' => $citeureup->id,
            'delivery_type' => 'pihak_ketiga',
            'is_served' => true,
            'minimum_subtotal' => 0,
            'delivery_fee_type' => DeliveryRule::FEE_CONFIRM,
            'delivery_fee' => 0,
            'packaging_fee_per_person' => 0,
            'packaging_fee_confirmed' => true,
            'order_fee' => 0,
            'order_fee_confirmed' => true,
            'verified_at' => $now->copy()->subDays(45),
        ]);

        $this->weekHours($rule, '13:00', '22:30');

        $menu = Menu::create([
            'warung_id' => $warung->id,
            'name' => 'Kopi Susu Gula Aren',
            'price' => 12000,
            'menu_type' => Menu::TYPE_DRINK,
        ]);

        MealCombination::create([
            'warung_id' => $warung->id,
            'type' => MealCombination::TYPE_PACKAGE,
            'package_menu_id' => $menu->id,
        ]);
    }

    protected function extraWarungs(Carbon $now, Location $kecamatan, Location $sukabirus, Location $citeureup, array $kategori): void
    {
        $data = [
            [
                'config' => [
                    'name' => 'Nasi Goreng Pak Kumis',
                    'slug' => 'nasi-goreng-pak-kumis',
                    'description' => 'Nasi goreng kampung dengan telur mata sapi, kerupuk, dan acar.',
                    'address' => 'Jl. Citeureup Raya No. 21, Dayeuhkolot',
                    'location_id' => $kecamatan->id,
                    'whatsapp' => '6281234001122',
                    'photo' => 'warungs/nasi-goreng-pak-kumis.jpg',
                    'categories' => [$kategori['Aneka Nasi']->id],
                    'target' => $citeureup,
                    'open' => '16:00',
                    'close' => '23:00',
                    'minimum' => 12000,
                    'fee_type' => DeliveryRule::FEE_FIXED,
                    'fee' => 4000,
                    'packaging' => 1000,
                    'packaging_confirmed' => true,
                    'order_fee' => 0,
                    'order_fee_confirmed' => true,
                    'verification' => 'recent',
                ],
                'menus' => [
                    'paket' => ['name' => 'Paket Nasi Goreng Spesial', 'price' => 15000, 'type' => Menu::TYPE_PACKAGE, 'description' => 'Nasi goreng, telur mata sapi, kerupuk, dan acar.', 'portion' => '1 porsi', 'one_person' => true, 'sort' => 1],
                    'teh' => ['name' => 'Es Teh Manis', 'price' => 4000, 'type' => Menu::TYPE_DRINK, 'sort' => 2],
                ],
                'combinations' => [
                    ['type' => MealCombination::TYPE_PACKAGE, 'package' => 'paket'],
                ],
            ],
            [
                'config' => [
                    'name' => 'Bakso Pak Tono',
                    'slug' => 'bakso-pak-tono',
                    'description' => 'Bakso sapi urat dengan mie, tahu, dan kuah kaldu hangat.',
                    'address' => 'Jl. Sukabirus No. 5, Dayeuhkolot',
                    'location_id' => $kecamatan->id,
                    'whatsapp' => '6285712340101',
                    'photo' => 'warungs/bakso-pak-tono.jpg',
                    'categories' => [$kategori['Bakso & Mie']->id],
                    'target' => $sukabirus,
                    'open' => '09:00',
                    'close' => '21:30',
                    'minimum' => 10000,
                    'fee_type' => DeliveryRule::FEE_FIXED,
                    'fee' => 3000,
                    'packaging' => 1000,
                    'packaging_confirmed' => true,
                    'order_fee' => 0,
                    'order_fee_confirmed' => true,
                    'verification' => 'old',
                ],
                'menus' => [
                    'paket' => ['name' => 'Paket Bakso Campur Spesial', 'price' => 13000, 'type' => Menu::TYPE_PACKAGE, 'description' => 'Bakso urat, bakso halus, mie, tahu, dan kuah kaldu.', 'portion' => '1 mangkuk', 'one_person' => true, 'sort' => 1],
                    'teh' => ['name' => 'Es Teh Manis', 'price' => 4000, 'type' => Menu::TYPE_DRINK, 'sort' => 2, 'availability' => 'soldout'],
                ],
                'combinations' => [
                    ['type' => MealCombination::TYPE_PACKAGE, 'package' => 'paket'],
                ],
            ],
            [
                'config' => [
                    'name' => 'Mie Ayam Bu Yati',
                    'slug' => 'mie-ayam-bu-yati',
                    'description' => 'Mie ayam jamur dengan pangsit goreng dan kuah terpisah.',
                    'address' => 'Jl. Citeureup Raya No. 109, Dayeuhkolot',
                    'location_id' => $kecamatan->id,
                    'whatsapp' => '6285712340102',
                    'photo' => 'warungs/mie-ayam-bu-yati.jpg',
                    'categories' => [$kategori['Bakso & Mie']->id],
                    'target' => $citeureup,
                    'open' => '09:00',
                    'close' => '21:00',
                    'minimum' => 10000,
                    'fee_type' => DeliveryRule::FEE_FIXED,
                    'fee' => 3000,
                    'packaging' => 1000,
                    'packaging_confirmed' => true,
                    'order_fee' => 0,
                    'order_fee_confirmed' => true,
                    'verification' => 'recent',
                ],
                'menus' => [
                    'paket' => ['name' => 'Paket Mie Ayam Spesial', 'price' => 14000, 'type' => Menu::TYPE_PACKAGE, 'description' => 'Mie ayam jamur, pangsit goreng, dan sayuran.', 'portion' => '1 mangkuk', 'one_person' => true, 'sort' => 1],
                    'pangsit' => ['name' => 'Pangsit Goreng (5 pcs)', 'price' => 5000, 'type' => Menu::TYPE_SNACK, 'sort' => 2],
                    'teh' => ['name' => 'Es Teh Manis', 'price' => 4000, 'type' => Menu::TYPE_DRINK, 'sort' => 3],
                ],
                'combinations' => [
                    ['type' => MealCombination::TYPE_PACKAGE, 'package' => 'paket'],
                ],
            ],
            [
                'config' => [
                    'name' => 'Sate Ayam Cak Udin',
                    'slug' => 'sate-ayam-cak-udin',
                    'description' => 'Sate ayam madura dengan bumbu kacang dan lontong.',
                    'address' => 'Jl. Citeureup Raya No. 77, Dayeuhkolot',
                    'location_id' => $kecamatan->id,
                    'whatsapp' => '6285712340103',
                    'photo' => 'warungs/sate-ayam-cak-udin.jpg',
                    'categories' => [$kategori['Sate & Geprek']->id],
                    'target' => $citeureup,
                    'open' => '10:00',
                    'close' => '22:00',
                    'minimum' => 15000,
                    'fee_type' => DeliveryRule::FEE_FIXED,
                    'fee' => 5000,
                    'packaging' => 1500,
                    'packaging_confirmed' => true,
                    'order_fee' => 0,
                    'order_fee_confirmed' => true,
                    'verification' => 'recent',
                ],
                'menus' => [
                    'paket' => ['name' => 'Paket Sate Ayam + Nasi', 'price' => 18000, 'type' => Menu::TYPE_PACKAGE, 'description' => 'Sepuluh tusuk sate ayam, bumbu kacang, dan nasi.', 'portion' => '1 porsi', 'one_person' => true, 'sort' => 1],
                    'nasi' => ['name' => 'Nasi Putih', 'price' => 4000, 'type' => Menu::TYPE_RICE, 'sort' => 2],
                    'sate' => ['name' => 'Sate Ayam (10 tusuk)', 'price' => 15000, 'type' => Menu::TYPE_SIDE, 'sort' => 3],
                    'teh' => ['name' => 'Es Teh Manis', 'price' => 4000, 'type' => Menu::TYPE_DRINK, 'sort' => 4],
                ],
                'combinations' => [
                    ['type' => MealCombination::TYPE_PACKAGE, 'package' => 'paket'],
                    ['type' => MealCombination::TYPE_PAIR, 'rice' => 'nasi', 'side' => 'sate'],
                ],
            ],
            [
                'config' => [
                    'name' => 'Ayam Geprek Bu Rina',
                    'slug' => 'ayam-geprek-bu-rina',
                    'description' => 'Ayam crispy digeprek sambal bawang, level pedas bisa dipilih.',
                    'address' => 'Jl. Sukabirus No. 88, Dayeuhkolot',
                    'location_id' => $kecamatan->id,
                    'whatsapp' => '6285712340104',
                    'photo' => 'warungs/ayam-geprek-bu-rina.jpg',
                    'categories' => [$kategori['Sate & Geprek']->id, $kategori['Aneka Nasi']->id],
                    'target' => $sukabirus,
                    'open' => '10:00',
                    'close' => '22:00',
                    'minimum' => 10000,
                    'fee_type' => DeliveryRule::FEE_CONFIRM,
                    'fee' => 0,
                    'packaging' => 1000,
                    'packaging_confirmed' => false,
                    'order_fee' => 0,
                    'order_fee_confirmed' => false,
                    'verification' => 'recent',
                ],
                'menus' => [
                    'paket' => ['name' => 'Paket Geprek + Nasi', 'price' => 15000, 'type' => Menu::TYPE_PACKAGE, 'description' => 'Ayam crispy geprek sambal bawang, nasi, dan lalapan.', 'portion' => '1 porsi', 'one_person' => true, 'sort' => 1],
                    'teh' => ['name' => 'Es Teh Manis', 'price' => 4000, 'type' => Menu::TYPE_DRINK, 'sort' => 2, 'availability' => 'soldout'],
                ],
                'combinations' => [
                    ['type' => MealCombination::TYPE_PACKAGE, 'package' => 'paket'],
                ],
            ],
            [
                'config' => [
                    'name' => 'Nasi Padang Sederhana',
                    'slug' => 'nasi-padang-sederhana',
                    'description' => 'Nasi padang dengan ayam pop, rendang, dan sambal ijo.',
                    'address' => 'Jl. Dayeuhkolot Raya No. 3, Dayeuhkolot',
                    'location_id' => $kecamatan->id,
                    'whatsapp' => '6285712340105',
                    'photo' => 'warungs/nasi-padang-sederhana.jpg',
                    'categories' => [$kategori['Aneka Nasi']->id],
                    'target' => $kecamatan,
                    'open' => '08:00',
                    'close' => '21:00',
                    'minimum' => 15000,
                    'fee_type' => DeliveryRule::FEE_FIXED,
                    'fee' => 4000,
                    'packaging' => 1000,
                    'packaging_confirmed' => true,
                    'order_fee' => 0,
                    'order_fee_confirmed' => true,
                    'verification' => 'old',
                ],
                'menus' => [
                    'paket' => ['name' => 'Paket Nasi Padang Ayam Pop', 'price' => 19000, 'type' => Menu::TYPE_PACKAGE, 'description' => 'Nasi, ayam pop, rendang, sayur, dan sambal ijo.', 'portion' => '1 porsi', 'one_person' => true, 'sort' => 1],
                    'nasi' => ['name' => 'Nasi Putih', 'price' => 5000, 'type' => Menu::TYPE_RICE, 'sort' => 2],
                    'rendang' => ['name' => 'Rendang Daging', 'price' => 16000, 'type' => Menu::TYPE_SIDE, 'sort' => 3],
                    'teh' => ['name' => 'Es Teh Manis', 'price' => 4000, 'type' => Menu::TYPE_DRINK, 'sort' => 4],
                ],
                'combinations' => [
                    ['type' => MealCombination::TYPE_PACKAGE, 'package' => 'paket'],
                    ['type' => MealCombination::TYPE_PAIR, 'rice' => 'nasi', 'side' => 'rendang'],
                ],
            ],
            [
                'config' => [
                    'name' => 'Pecel Lele Pak Haji',
                    'slug' => 'pecel-lele-pak-haji',
                    'description' => 'Lele goreng garing dengan sambal pecel dan nasi hangat.',
                    'address' => 'Jl. Citeureup Raya No. 55, Dayeuhkolot',
                    'location_id' => $kecamatan->id,
                    'whatsapp' => '6285712340106',
                    'photo' => 'warungs/pecel-lele-pak-haji.jpg',
                    'categories' => [$kategori['Aneka Nasi']->id, $kategori['Sate & Geprek']->id],
                    'target' => $citeureup,
                    'open' => '16:00',
                    'close' => '22:30',
                    'minimum' => 12000,
                    'fee_type' => DeliveryRule::FEE_FIXED,
                    'fee' => 3000,
                    'packaging' => 1000,
                    'packaging_confirmed' => true,
                    'order_fee' => 0,
                    'order_fee_confirmed' => true,
                    'verification' => 'recent',
                ],
                'menus' => [
                    'paket' => ['name' => 'Paket Pecel Lele + Nasi', 'price' => 14000, 'type' => Menu::TYPE_PACKAGE, 'description' => 'Lele goreng, nasi, lalapan, dan sambal pecel.', 'portion' => '1 porsi', 'one_person' => true, 'sort' => 1],
                    'teh' => ['name' => 'Es Teh Manis', 'price' => 4000, 'type' => Menu::TYPE_DRINK, 'sort' => 2],
                ],
                'combinations' => [
                    ['type' => MealCombination::TYPE_PACKAGE, 'package' => 'paket'],
                ],
            ],
            [
                'config' => [
                    'name' => 'Martabak Bangka 88',
                    'slug' => 'martabak-bangka-88',
                    'description' => 'Martabak manis dan telur yang dimasak dadakan.',
                    'address' => 'Jl. Citeureup Raya No. 132, Dayeuhkolot',
                    'location_id' => $kecamatan->id,
                    'whatsapp' => '6285712340107',
                    'photo' => 'warungs/martabak-bangka-88.jpg',
                    'categories' => [$kategori['Martabak & Roti']->id],
                    'target' => $citeureup,
                    'open' => '15:00',
                    'close' => '23:00',
                    'minimum' => 20000,
                    'fee_type' => DeliveryRule::FEE_FIXED,
                    'fee' => 5000,
                    'packaging' => 1000,
                    'packaging_confirmed' => true,
                    'order_fee' => 0,
                    'order_fee_confirmed' => true,
                    'verification' => 'recent',
                ],
                'menus' => [
                    'manis' => ['name' => 'Martabak Manis Potong (1 orang)', 'price' => 18000, 'type' => Menu::TYPE_PACKAGE, 'description' => 'Satu potong martabak manis cokelat keju.', 'portion' => '1 orang', 'one_person' => true, 'sort' => 1],
                    'telur' => ['name' => 'Martabak Telur Potong (1 orang)', 'price' => 22000, 'type' => Menu::TYPE_PACKAGE, 'description' => 'Satu potong martabak telur isi daging.', 'portion' => '1 orang', 'one_person' => true, 'sort' => 2],
                ],
                'combinations' => [
                    ['type' => MealCombination::TYPE_PACKAGE, 'package' => 'manis'],
                    ['type' => MealCombination::TYPE_PACKAGE, 'package' => 'telur'],
                ],
            ],
            [
                'config' => [
                    'name' => 'Soto Betawi Bang Jali',
                    'slug' => 'soto-betawi-bang-jali',
                    'description' => 'Soto betawi kuah santan dengan daging sapi dan emping.',
                    'address' => 'Jl. Sukabirus No. 19, Dayeuhkolot',
                    'location_id' => $kecamatan->id,
                    'whatsapp' => '6285712340108',
                    'photo' => 'warungs/soto-betawi-bang-jali.jpg',
                    'categories' => [$kategori['Aneka Nasi']->id],
                    'target' => $sukabirus,
                    'open' => '07:00',
                    'close' => '21:00',
                    'minimum' => 12000,
                    'fee_type' => DeliveryRule::FEE_CONFIRM,
                    'fee' => 0,
                    'packaging' => 1000,
                    'packaging_confirmed' => false,
                    'order_fee' => 0,
                    'order_fee_confirmed' => false,
                    'verification' => 'recent',
                ],
                'menus' => [
                    'paket' => ['name' => 'Paket Soto Betawi + Nasi', 'price' => 17000, 'type' => Menu::TYPE_PACKAGE, 'description' => 'Soto betawi, nasi, emping, dan bawang goreng.', 'portion' => '1 porsi', 'one_person' => true, 'sort' => 1],
                    'teh' => ['name' => 'Es Teh Manis', 'price' => 4000, 'type' => Menu::TYPE_DRINK, 'sort' => 2],
                ],
                'combinations' => [
                    ['type' => MealCombination::TYPE_PACKAGE, 'package' => 'paket'],
                ],
            ],
            [
                'config' => [
                    'name' => 'Nasi Uduk Bu Siti',
                    'slug' => 'nasi-uduk-bu-siti',
                    'description' => 'Nasi uduk gurih dengan ayam goreng dan orek tempe.',
                    'address' => 'Jl. Citeureup Raya No. 61, Dayeuhkolot',
                    'location_id' => $kecamatan->id,
                    'whatsapp' => '6285712340109',
                    'photo' => 'warungs/nasi-uduk-bu-siti.jpg',
                    'categories' => [$kategori['Aneka Nasi']->id],
                    'target' => $citeureup,
                    'open' => '06:00',
                    'close' => '20:00',
                    'minimum' => 10000,
                    'fee_type' => DeliveryRule::FEE_FIXED,
                    'fee' => 3000,
                    'packaging' => 1000,
                    'packaging_confirmed' => true,
                    'order_fee' => 0,
                    'order_fee_confirmed' => true,
                    'verification' => 'recent',
                ],
                'menus' => [
                    'paket' => ['name' => 'Paket Nasi Uduk Komplit', 'price' => 15000, 'type' => Menu::TYPE_PACKAGE, 'description' => 'Nasi uduk, ayam goreng, orek tempe, dan sambal.', 'portion' => '1 porsi', 'one_person' => true, 'sort' => 1],
                    'nasi' => ['name' => 'Nasi Uduk', 'price' => 6000, 'type' => Menu::TYPE_RICE, 'sort' => 2],
                    'ayam' => ['name' => 'Ayam Goreng', 'price' => 10000, 'type' => Menu::TYPE_SIDE, 'sort' => 3, 'availability' => 'soldout'],
                    'teh' => ['name' => 'Es Teh Manis', 'price' => 4000, 'type' => Menu::TYPE_DRINK, 'sort' => 4],
                ],
                'combinations' => [
                    ['type' => MealCombination::TYPE_PACKAGE, 'package' => 'paket'],
                    ['type' => MealCombination::TYPE_PAIR, 'rice' => 'nasi', 'side' => 'ayam'],
                ],
            ],
            [
                'config' => [
                    'name' => 'Roti Bakar 88',
                    'slug' => 'roti-bakar-88',
                    'description' => 'Roti bakar keju, cokelat, dan srikaya untuk malam hari.',
                    'address' => 'Jl. Citeureup Raya No. 145, Dayeuhkolot',
                    'location_id' => $kecamatan->id,
                    'whatsapp' => '6285712340110',
                    'photo' => 'warungs/roti-bakar-88.jpg',
                    'categories' => [$kategori['Martabak & Roti']->id],
                    'target' => $citeureup,
                    'open' => '16:00',
                    'close' => '23:00',
                    'minimum' => 8000,
                    'fee_type' => DeliveryRule::FEE_FIXED,
                    'fee' => 4000,
                    'packaging' => 500,
                    'packaging_confirmed' => true,
                    'order_fee' => 0,
                    'order_fee_confirmed' => true,
                    'verification' => 'recent',
                ],
                'menus' => [
                    'paket' => ['name' => 'Paket Roti Bakar Keju + Teh', 'price' => 12000, 'type' => Menu::TYPE_PACKAGE, 'description' => 'Roti bakar keju dan es teh manis.', 'portion' => '1 orang', 'one_person' => true, 'sort' => 1],
                    'teh' => ['name' => 'Es Teh Manis', 'price' => 4000, 'type' => Menu::TYPE_DRINK, 'sort' => 2],
                ],
                'combinations' => [
                    ['type' => MealCombination::TYPE_PACKAGE, 'package' => 'paket'],
                ],
            ],
            [
                'config' => [
                    'name' => 'Kopi Susu Lembang',
                    'slug' => 'kopi-susu-lembang',
                    'description' => 'Es kopi susu gula aren dan camilan sore di dekat kampus.',
                    'address' => 'Jl. Telekomunikasi No. 12, Dayeuhkolot',
                    'location_id' => $kecamatan->id,
                    'whatsapp' => '6285712340111',
                    'photo' => 'warungs/es-kopi-lembang.jpg',
                    'categories' => [$kategori['Minuman']->id],
                    'target' => $kecamatan,
                    'open' => '10:00',
                    'close' => '22:00',
                    'minimum' => 0,
                    'fee_type' => DeliveryRule::FEE_FIXED,
                    'fee' => 4000,
                    'packaging' => 1000,
                    'packaging_confirmed' => true,
                    'order_fee' => 0,
                    'order_fee_confirmed' => true,
                    'verification' => 'none',
                ],
                'menus' => [
                    'kopi' => ['name' => 'Es Kopi Susu Gula Aren', 'price' => 13000, 'type' => Menu::TYPE_DRINK, 'sort' => 1],
                ],
                'combinations' => [],
            ],
        ];

        foreach ($data as $warung) {
            $this->seedPublishedWarung($now, $warung['config'], $warung['menus'], $warung['combinations']);
        }
    }

    protected function seedPublishedWarung(Carbon $now, array $config, array $menuSpec, array $combinations): void
    {
        $existing = Warung::where('slug', $config['slug'])->first();

        if ($existing) {
            if (! $existing->photo && ! empty($config['photo'])) {
                $existing->update(['photo' => $this->photoPath($config['photo'])]);
            }

            return;
        }

        $warung = Warung::create([
            'name' => $config['name'],
            'slug' => $config['slug'],
            'description' => $config['description'],
            'address' => $config['address'],
            'location_id' => $config['location_id'],
            'timezone' => 'Asia/Jakarta',
            'whatsapp' => $config['whatsapp'],
            'photo' => $this->photoPath($config['photo'] ?? null),
            'status' => Warung::STATUS_PUBLISHED,
            'delivery_active' => true,
            'verified_at' => $now,
        ]);

        $warung->categories()->sync($config['categories']);
        $this->weekHours($warung, $config['open'], $config['close']);

        $verifiedAt = match ($config['verification'] ?? 'recent') {
            'old' => $now->copy()->subDays(45),
            'none' => null,
            default => $now->copy()->subDays(2),
        };

        $rule = DeliveryRule::create([
            'warung_id' => $warung->id,
            'target_type' => 'location',
            'location_id' => $config['target']->id,
            'delivery_type' => 'mandiri',
            'is_served' => true,
            'minimum_subtotal' => $config['minimum'],
            'delivery_fee_type' => $config['fee_type'],
            'delivery_fee' => $config['fee'],
            'packaging_fee_per_person' => $config['packaging'],
            'packaging_fee_confirmed' => $config['packaging_confirmed'],
            'order_fee' => $config['order_fee'],
            'order_fee_confirmed' => $config['order_fee_confirmed'],
            'verified_at' => $verifiedAt,
            'verified_by' => $verifiedAt ? User::where('email', 'admin@warunghub.id')->value('id') : null,
        ]);

        $this->weekHours($rule, $config['open'], $config['close']);

        $menus = [];

        foreach ($menuSpec as $key => $spec) {
            $menus[$key] = Menu::create([
                'warung_id' => $warung->id,
                'name' => $spec['name'],
                'description' => $spec['description'] ?? null,
                'price' => $spec['price'],
                'menu_type' => $spec['type'],
                'portion_size' => $spec['portion'] ?? null,
                'is_one_person_package' => $spec['one_person'] ?? false,
                'sort_order' => $spec['sort'] ?? 1,
            ]);

            $state = $spec['availability'] ?? 'available';

            if ($state === 'stale') {
                continue;
            }

            MenuAvailability::create([
                'menu_id' => $menus[$key]->id,
                'status' => $state === 'soldout' ? MenuAvailability::STATUS_SOLD_OUT : MenuAvailability::STATUS_AVAILABLE,
                'valid_from' => $now->copy()->startOfDay(),
                'valid_until' => $now->copy()->endOfDay(),
                'confirmed_at' => $now->copy()->subHours(2),
                'source' => 'WhatsApp pemilik',
            ]);
        }

        foreach ($combinations as $combination) {
            MealCombination::create([
                'warung_id' => $warung->id,
                'type' => $combination['type'],
                'rice_menu_id' => isset($combination['rice']) ? $menus[$combination['rice']]->id : null,
                'side_menu_id' => isset($combination['side']) ? $menus[$combination['side']]->id : null,
                'package_menu_id' => isset($combination['package']) ? $menus[$combination['package']]->id : null,
            ]);
        }
    }

    protected function photoPath(?string $path): ?string
    {
        return $path && file_exists(storage_path('app/public/'.$path)) ? $path : null;
    }

    protected function weekHours(object $owner, string $open, string $close): void
    {
        foreach (range(1, 7) as $day) {
            if ($owner instanceof Warung) {
                OperatingHour::create([
                    'warung_id' => $owner->id,
                    'day' => $day,
                    'open_time' => $open,
                    'close_time' => $close,
                ]);
            } else {
                DeliveryHour::create([
                    'delivery_rule_id' => $owner->id,
                    'day' => $day,
                    'open_time' => $open,
                    'close_time' => $close,
                ]);
            }
        }
    }
}
