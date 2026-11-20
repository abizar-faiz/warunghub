<?php

namespace App\Http\Controllers;

use App\Models\Warung;
use Carbon\Carbon;
use Illuminate\Http\Request;

class RecommendationController extends Controller
{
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
        $nowJakarta = Carbon::now('Asia/Jakarta');

        // Pemetaan hari Indonesia tanpa bergantung pada locale OS
        $dayMap = [
            0 => 'Minggu',
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
        ];
        $todayName = $dayMap[$nowJakarta->dayOfWeek];

        $hasSearched = $request->filled('budget');
        $budget = $request->filled('budget') ? (int) $request->budget : null;
        $people = $request->filled('people') ? max(1, min(10, (int) $request->people)) : 1;
        $serviceTime = $request->input('service_time', $nowJakarta->format('H:i'));

        $userLat = $request->filled('lat') ? (float) $request->lat : null;
        $userLng = $request->filled('lng') ? (float) $request->lng : null;
        $locationLabel = $request->input('location_label');

        if ($request->filled('preset') && isset($presets[$request->preset])) {
            $userLat = $presets[$request->preset]['lat'];
            $userLng = $presets[$request->preset]['lng'];
            $locationLabel = $presets[$request->preset]['label'];
        }

        $confirmedResults = collect();
        $unconfirmedResults = collect();
        $emptyReasons = [];

        if ($hasSearched && $budget !== null) {
            $warungs = Warung::with([
                'categories',
                'deliveryRules',
                'operatingHours',
                'menus' => function ($q) {
                    $q->where('is_active', true)
                      ->whereIn('menu_type', ['paket', 'nasi', 'lauk']);
                },
            ])
                ->where('status', 'published')
                ->where('delivery_active', true)
                ->get();

            // Pelacak penyebab jika tidak ada hasil yang lolos
            $failStats = [
                'radius' => 0,
                'schedule' => 0,
                'min_order' => 0,
                'budget' => 0,
                'availability' => 0,
            ];

            foreach ($warungs as $warung) {
                $rule = $warung->deliveryRules->first();
                if (! $rule) {
                    continue;
                }

                // 1. Cek Cakupan Radius Pengantaran (jika lokasi diisi)
                $distanceKm = null;
                if ($userLat !== null && $userLng !== null) {
                    if ($warung->latitude === null || $warung->longitude === null) {
                        $failStats['radius']++;
                        continue;
                    }
                    $distanceKm = $this->calculateDistanceKm(
                        $userLat,
                        $userLng,
                        (float) $warung->latitude,
                        (float) $warung->longitude
                    );
                    if ($distanceKm > (float) $rule->max_distance_km) {
                        $failStats['radius']++;
                        continue;
                    }
                }

                // 2. Cek Jadwal Operasional Hari Berjalan & Waktu Layanan
                $todaySchedule = $warung->operatingHours->firstWhere('day', $todayName);
                if ($todaySchedule) {
                    if ($todaySchedule->is_closed) {
                        $failStats['schedule']++;
                        continue;
                    }
                    $openStr = substr($todaySchedule->open_time, 0, 5);
                    $closeStr = substr($todaySchedule->close_time, 0, 5);
                    if ($serviceTime < $openStr || $serviceTime > $closeStr) {
                        $failStats['schedule']++;
                        continue;
                    }
                }

                // 3. Evaluasi setiap pilihan menu makanan pada warung ini
                foreach ($warung->menus as $menu) {
                    if ($menu->availability === 'habis') {
                        $failStats['availability']++;
                        continue;
                    }

                    $subtotal = $menu->price * $people;

                    // Cek Minimum Pembelian berdasarkan subtotal makanan
                    if ($subtotal < $rule->minimum_order) {
                        $failStats['min_order']++;
                        continue;
                    }

                    // Hitung Total Estimasi (subtotal + ongkir sekali kirim + biaya kemasan per orang)
                    $deliveryFee = $rule->is_fee_confirmed ? $rule->delivery_fee : 0;
                    $packagingTotal = $rule->is_fee_confirmed ? ($rule->packaging_fee * $people) : 0;
                    $totalEstimasi = $subtotal + $deliveryFee + $packagingTotal;

                    if ($totalEstimasi > $budget) {
                        $failStats['budget']++;
                        continue;
                    }

                    // Susun Alasan Rekomendasi secara transparan berdasarkan data aktual
                    $reasons = [];
                    $sisaBudget = $budget - $totalEstimasi;
                    $reasons[] = "Total estimasi Rp" . number_format($totalEstimasi, 0, ',', '.') . " masuk dalam anggaran Rp" . number_format($budget, 0, ',', '.') . " (sisa Rp" . number_format($sisaBudget, 0, ',', '.') . ").";

                    if ($distanceKm !== null) {
                        $reasons[] = "Lokasi tujuan berjarak {$distanceKm} km, masih dalam radius antar maksimal {$rule->max_distance_km} km.";
                    } else {
                        $reasons[] = "Radius pengantaran warung mencakup hingga {$rule->max_distance_km} km (" . ucfirst(str_replace('_', ' ', $rule->delivery_type)) . ").";
                    }

                    if ($rule->minimum_order > 0) {
                        $reasons[] = "Subtotal Rp" . number_format($subtotal, 0, ',', '.') . " telah memenuhi minimum pembelian Rp" . number_format($rule->minimum_order, 0, ',', '.') . ".";
                    } else {
                        $reasons[] = "Tidak ada syarat minimum pembelian pada warung ini.";
                    }

                    if ($todaySchedule) {
                        $reasons[] = "Jadwal hari {$todayName} buka pukul " . substr($todaySchedule->open_time, 0, 5) . " - " . substr($todaySchedule->close_time, 0, 5) . " (sesuai waktu layanan {$serviceTime}).";
                    }

                    if ($menu->status_updated_at) {
                        $reasons[] = "Status ketersediaan menu diperbarui " . $menu->status_updated_at->diffForHumans() . " (" . ucfirst(str_replace('_', ' ', $menu->availability)) . ").";
                    }

                    // Siapkan draf pesan WhatsApp khusus dari hasil rekomendasi
                    $tujuanText = $locationLabel ?: 'lokasi saya';
                    $estimasiText = $rule->is_fee_confirmed
                        ? "Rp" . number_format($totalEstimasi, 0, ',', '.')
                        : "Rp" . number_format($subtotal, 0, ',', '.') . " (ongkir & kemasan perlu dikonfirmasi)";

                    $waDraft = "Halo *{$warung->warung_name}*, saya menemukan rekomendasi di *WarungHub*.\n"
                        . "Saya ingin memesan:\n"
                        . "- {$people}x {$menu->menu_name} (@ Rp" . number_format($menu->price, 0, ',', '.') . ")\n"
                        . "- Tujuan pengantaran: {$tujuanText}\n"
                        . "- Waktu layanan: Hari ini ({$todayName}), pukul {$serviceTime}\n"
                        . "- Total estimasi: {$estimasiText}\n"
                        . "Apakah menu tersedia dan bisa diantar? Terima kasih!";

                    $item = (object) [
                        'warung' => $warung,
                        'menu' => $menu,
                        'rule' => $rule,
                        'people' => $people,
                        'subtotal' => $subtotal,
                        'delivery_fee' => $rule->delivery_fee,
                        'packaging_total' => $rule->packaging_fee * $people,
                        'total_estimasi' => $totalEstimasi,
                        'distance_km' => $distanceKm,
                        'reasons' => $reasons,
                        'wa_url' => "https://wa.me/{$warung->whatsapp}?text=" . rawurlencode($waDraft),
                    ];

                    // Pisahkan antara biaya terkonfirmasi vs perlu dikonfirmasi
                    if ($rule->is_fee_confirmed) {
                        $confirmedResults->push($item);
                    } else {
                        $unconfirmedResults->push($item);
                    }
                }
            }

            // Jika hasil kosong, susun alasan yang dapat ditindaklanjuti pengguna
            if ($confirmedResults->isEmpty() && $unconfirmedResults->isEmpty()) {
                if ($failStats['budget'] > 0) {
                    $emptyReasons[] = "Anggaran Rp" . number_format($budget, 0, ',', '.') . " untuk {$people} orang belum mencukupi total harga menu dan biaya pengantaran.";
                }
                if ($failStats['min_order'] > 0) {
                    $emptyReasons[] = "Subtotal pesanan belum memenuhi batas minimum pembelian yang ditetapkan oleh warung.";
                }
                if ($failStats['radius'] > 0) {
                    $emptyReasons[] = "Titik tujuan pengantaran berada di luar radius delivery warung yang tersedia.";
                }
                if ($failStats['schedule'] > 0) {
                    $emptyReasons[] = "Warung sedang tutup atau di luar jam operasional pada waktu layanan ({$serviceTime}).";
                }
                if ($failStats['availability'] > 0) {
                    $emptyReasons[] = "Menu yang sesuai sedang berstatus habis hari ini.";
                }
                if (empty($emptyReasons)) {
                    $emptyReasons[] = "Belum ada data warung atau menu aktif yang sesuai dengan kombinasi filter saat ini.";
                }
            }
        }

        return view('public.rekomendasi', compact(
            'presets',
            'todayName',
            'hasSearched',
            'budget',
            'people',
            'serviceTime',
            'userLat',
            'userLng',
            'locationLabel',
            'confirmedResults',
            'unconfirmedResults',
            'emptyReasons'
        ));
    }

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