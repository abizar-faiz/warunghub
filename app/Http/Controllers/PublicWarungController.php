<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Warung;
use Illuminate\Http\Request;

class PublicWarungController extends Controller
{
    // Daftar titik lokasi tujuan manual di sekitar kampus
    private function getPresetLocations(): array
    {
        return [
            'telkom_gku' => [
                'label' => 'Kampus Telkom University (GKU / Landmark)',
                'lat' => -6.97300000,
                'lng' => 107.63030000,
            ],
            'sukabirus' => [
                'label' => 'Area Kos Jl. Sukabirus',
                'lat' => -6.97550000,
                'lng' => 107.63180000,
            ],
            'gate_4' => [
                'label' => 'Gate 4 / Jl. Telekomunikasi',
                'lat' => -6.97680000,
                'lng' => 107.63010000,
            ],
            'sukapura' => [
                'label' => 'Area Kos Jl. Sukapura',
                'lat' => -6.96890000,
                'lng' => 107.62850000,
            ],
            'bojongsoang' => [
                'label' => 'Jl. Raya Bojongsoang',
                'lat' => -6.98150000,
                'lng' => 107.63400000,
            ],
            'luar_jangkauan' => [
                'label' => 'Gedung Sate Bandung (Tes Luar Radius)',
                'lat' => -6.90247100,
                'lng' => 107.61881000,
            ],
        ];
    }

    public function index(Request $request)
    {
        $presets = $this->getPresetLocations();
        $categories = Category::orderBy('category_name')->get();

        // Tentukan koordinat tujuan (dari GPS browser atau pilihan manual)
        $userLat = $request->filled('lat') ? (float) $request->lat : null;
        $userLng = $request->filled('lng') ? (float) $request->lng : null;
        $locationLabel = $request->input('location_label');

        if ($request->filled('preset') && isset($presets[$request->preset])) {
            $userLat = $presets[$request->preset]['lat'];
            $userLng = $presets[$request->preset]['lng'];
            $locationLabel = $presets[$request->preset]['label'];
        }

        // Ambil warung yang sudah published dan delivery aktif
        $query = Warung::with(['categories', 'deliveryRules', 'menus' => function ($q) {
            $q->where('is_active', true);
        }])
            ->where('status', 'published')
            ->where('delivery_active', true);

        // Filter berdasarkan pencarian nama warung
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('warung_name', 'like', "%{$search}%");
        }

        // Filter berdasarkan kategori
        if ($request->filled('category')) {
            $categoryId = $request->category;
            $query->whereHas('categories', function ($q) use ($categoryId) {
                $q->where('categories.id', $categoryId);
            });
        }

        // Filter berdasarkan jenis delivery (mandiri / pihak_ketiga)
        if ($request->filled('delivery_type')) {
            $deliveryType = $request->delivery_type;
            $query->whereHas('deliveryRules', function ($q) use ($deliveryType) {
                $q->where('delivery_type', $deliveryType);
            });
        }

        $warungs = $query->get();

        // Jika pengguna menentukan lokasi, hitung jarak (Haversine) dan cocokan dengan radius delivery
        if ($userLat !== null && $userLng !== null) {
            $warungs = $warungs->map(function ($warung) use ($userLat, $userLng) {
                if ($warung->latitude !== null && $warung->longitude !== null) {
                    $warung->distance_km = $this->calculateDistanceKm(
                        $userLat,
                        $userLng,
                        (float) $warung->latitude,
                        (float) $warung->longitude
                    );
                } else {
                    $warung->distance_km = null;
                }
                return $warung;
            })->filter(function ($warung) {
                $rule = $warung->deliveryRules->first();
                if (! $rule || $warung->distance_km === null) {
                    return false;
                }
                return $warung->distance_km <= (float) $rule->max_distance_km;
            })->sortBy('distance_km')->values();
        }

        return view('public.home', compact(
            'warungs',
            'categories',
            'presets',
            'userLat',
            'userLng',
            'locationLabel'
        ));
    }

    public function show(Warung $warung, Request $request)
    {
        // Hanya warung yang published dan delivery aktif yang bisa dilihat publik
        if ($warung->status !== 'published' || ! $warung->delivery_active) {
            abort(404);
        }

        $warung->load([
            'categories',
            'deliveryRules',
            'operatingHours',
            'menus' => function ($q) {
                $q->where('is_active', true)->orderBy('menu_type')->orderBy('menu_name');
            },
        ]);

        $userLat = $request->filled('lat') ? (float) $request->lat : null;
        $userLng = $request->filled('lng') ? (float) $request->lng : null;
        $locationLabel = $request->input('location_label');
        $distanceKm = null;

        if ($userLat !== null && $userLng !== null && $warung->latitude !== null && $warung->longitude !== null) {
            $distanceKm = $this->calculateDistanceKm(
                $userLat,
                $userLng,
                (float) $warung->latitude,
                (float) $warung->longitude
            );
        }

        // Draf pesan WhatsApp umum
        $tujuanText = $locationLabel ? " ke area *{$locationLabel}*" : '';
        $defaultDraft = "Halo *{$warung->warung_name}*, saya menemukan warung Anda di *WarungHub*. Saya ingin menanyakan layanan delivery{$tujuanText} dan ketersediaan menu hari ini. Terima kasih!";

        return view('public.show', compact(
            'warung',
            'distanceKm',
            'locationLabel',
            'defaultDraft'
        ));
    }

    // Rumus Haversine untuk menghitung jarak antar 2 koordinat GPS dalam satuan Kilometer
    private function calculateDistanceKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return round($earthRadius * $c, 2);
    }
}