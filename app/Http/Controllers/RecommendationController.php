<?php

namespace App\Http\Controllers;

use App\Domain\Analytics;
use App\Domain\LocationContext;
use App\Domain\RecommendationEngine;
use App\Models\AnalyticsEvent;
use App\Models\Location;
use App\Models\MenuAvailability;
use App\Models\Warung;
use Carbon\Carbon;
use Illuminate\Http\Request;

class RecommendationController extends Controller
{
    public function index(Request $request)
    {
        $timezone = 'Asia/Jakarta';
        $now = Carbon::now($timezone);

        $location = LocationContext::resolve($request);
        $area = $location['area'];

        $input = [
            'budget' => $request->input('budget'),
            'people' => $request->input('people'),
            'waktu' => $request->input('waktu'),
            'jenis' => $request->input('jenis'),
        ];

        $hasSearched = ! $request->boolean('draft') && ($request->filled('budget') || $request->filled('people'));

        $engine = RecommendationEngine::forRequest(
            $input['budget'],
            $input['people'],
            $area,
            $input['waktu'],
            $input['jenis'],
            $now,
        );

        $results = null;
        $errors = [];
        $payload = null;

        if ($hasSearched) {
            Analytics::record(AnalyticsEvent::RECOMMENDATION_REQUESTED, [
                'location_id' => $area?->id,
                'people' => is_numeric($input['people']) ? (int) $input['people'] : null,
                'budget_bucket' => Analytics::budgetBucket(is_numeric($input['budget']) ? (int) $input['budget'] : null),
            ]);

            if (! $engine) {
                $errors = $this->validationErrors($input, $area, $now);
            } else {
                $results = $engine->run();
                $payload = $this->payload($results);
                $total = $results['verified']->count() + $results['unconfirmed']->count();

                Analytics::record($total > 0 ? AnalyticsEvent::RECOMMENDATION_SHOWN : AnalyticsEvent::NO_MATCH, [
                    'location_id' => $area?->id,
                    'people' => $input['people'],
                    'budget_bucket' => Analytics::budgetBucket($input['budget']),
                    'matched' => $total > 0,
                    'reason_code' => $total > 0 ? null : $this->primaryReason($results['reasons']),
                ]);
            }
        }

        $slots = self::slots($now);

        return view('public.rekomendasi', [
            'area' => $area,
            'point' => $location['label'],
            'input' => $input,
            'hasSearched' => $hasSearched,
            'results' => $results,
            'errors' => $errors,
            'payload' => $payload,
            'slots' => $slots,
            'now' => $now,
        ]);
    }

    public function revalidate(Request $request)
    {
        $warungId = $request->integer('warung');
        $signature = (string) $request->input('signature');
        $isAvailable = false;

        $warung = Warung::with(['deliveryRules', 'menus.availabilities'])->find($warungId);

        if ($warung && $warung->isPubliclyVisible()) {
            $isAvailable = $signature === $this->signature($warung);
        }

        return response()->json([
            'ok' => $isAvailable,
            'message' => $isAvailable
                ? 'Data masih sama. Lanjutkan ke WhatsApp.'
                : 'Data warung berubah sejak hasil ditampilkan. Muat ulang hasil rekomendasi.',
            'url' => route('warung.show', $warung?->slug ?? ''),
        ]);
    }

    private function signature(Warung $warung): string
    {
        $prices = $warung->menus->where('is_active', true)->sortBy('id')->map(fn ($menu) => [
            $menu->id,
            $menu->price,
        ])->values();

        $availability = $warung->menus->flatMap(function ($menu) {
            return $menu->availabilities->map(fn (MenuAvailability $record) => [
                $record->menu_id,
                $record->status,
                $record->confirmed_at->timestamp,
                $record->valid_until->timestamp,
            ]);
        })->values();

        $rules = $warung->deliveryRules->map(fn ($rule) => [
            $rule->id,
            $rule->delivery_fee_type,
            $rule->delivery_fee,
            $rule->minimum_subtotal,
        ])->values();

        return substr(hash('sha256', json_encode([$warung->version, $prices, $availability, $rules])), 0, 24);
    }

    private function payload(array $results): array
    {
        $map = function (array $items) {
            return collect($items)->map(function ($item) {
                return [
                    'warung' => [
                        'id' => $item['warung']->id,
                        'name' => $item['warung']->name,
                        'slug' => $item['warung']->slug,
                        'whatsapp' => $item['warung']->whatsapp,
                        'timezone' => $item['warung']->timezone,
                        'signature' => $this->signature($item['warung']),
                    ],
                    'menus' => $item['menus']->map(fn ($menu) => [
                        'name' => $menu->name,
                        'price' => $menu->price,
                        'type' => $menu->menu_type,
                    ])->all(),
                    'subtotal' => $item['subtotal'],
                    'per_person' => $item['per_person'],
                    'delivery_fee' => $item['delivery_fee'],
                    'packaging_total' => $item['packaging_total'],
                    'order_fee' => $item['order_fee'],
                    'total' => $item['total'],
                    'remaining' => $item['remaining'],
                    'confirmed_at' => $item['confirmation_time']->toIso8601String(),
                    'rule' => [
                        'delivery_type' => $item['rule']->delivery_type,
                        'minimum_subtotal' => $item['rule']->minimum_subtotal,
                        'verified_at' => $item['rule']->verified_at?->toIso8601String(),
                        'target' => $item['rule']->location?->label(),
                    ],
                ];
            })->all();
        };

        return [
            'verified' => $map($results['verified']->all()),
            'unconfirmed' => $map($results['unconfirmed']->all()),
        ];
    }

    private function validationErrors(array $input, ?Location $area, Carbon $now): array
    {
        $errors = [];

        if (! is_numeric($input['budget']) || (int) $input['budget'] <= 0) {
            $errors['budget'] = 'Budget total wajib berupa angka rupiah positif.';
        }

        if (! is_numeric($input['people']) || (int) $input['people'] < 1 || (int) $input['people'] > 10) {
            $errors['people'] = 'Jumlah orang harus bilangan bulat 1 sampai 10.';
        }

        if (! $area) {
            $errors['lokasi'] = 'Aktifkan GPS agar titik antar Anda diketahui. Warunghub memakai koordinat persis perangkat.';
        }

        if (! $input['waktu'] || ! preg_match('/^\d{2}:\d{2}$/', (string) $input['waktu'])) {
            $errors['waktu'] = 'Pilih waktu layanan hari ini.';
        } elseif ($now->copy()->setTimeFromTimeString($input['waktu'].':00')->lessThanOrEqualTo($now)) {
            $errors['waktu'] = 'Waktu layanan sudah lewat. Pilih waktu setelah sekarang.';
        }

        return $errors;
    }

    private function primaryReason(array $reasons): ?string
    {
        foreach ($reasons as $key => $count) {
            if ($count > 0) {
                return $key;
            }
        }

        return null;
    }

    public static function slots(Carbon $now): array
    {
        $slots = [];
        $cursor = $now->copy()->second(0);
        $remainder = $cursor->minute % 30;

        if ($remainder !== 0) {
            $cursor->addMinutes(30 - $remainder);
        } else {
            $cursor->addMinutes(30);
        }

        $end = $now->copy()->endOfDay();

        while ($cursor->lessThan($end)) {
            $slots[] = $cursor->format('H:i');
            $cursor->addMinutes(30);
        }

        return $slots;
    }
}
