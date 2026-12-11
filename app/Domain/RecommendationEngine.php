<?php

namespace App\Domain;

use App\Models\DeliveryRule;
use App\Models\Location;
use App\Models\Menu;
use App\Models\MenuAvailability;
use App\Models\Warung;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class RecommendationEngine
{
    public const REASON_COVERAGE = 'coverage';
    public const REASON_SCHEDULE = 'schedule';
    public const REASON_MENU_NOT_UPDATED = 'menu_not_updated';
    public const REASON_SOLD_OUT = 'sold_out';
    public const REASON_MIN_ORDER = 'min_order';
    public const REASON_BUDGET = 'budget';
    public const REASON_RULE_UNVERIFIED = 'rule_unverified';

    public array $validated;
    public array $failCounts = [];

    public function __construct(
        public int $budget,
        public int $people,
        public ?Location $area,
        public string $serviceTime,
        public ?string $deliveryType,
        public CarbonInterface $now,
        public CarbonInterface $serviceMoment,
    ) {
        $this->failCounts = [
            self::REASON_COVERAGE => 0,
            self::REASON_SCHEDULE => 0,
            self::REASON_MENU_NOT_UPDATED => 0,
            self::REASON_SOLD_OUT => 0,
            self::REASON_MIN_ORDER => 0,
            self::REASON_BUDGET => 0,
            self::REASON_RULE_UNVERIFIED => 0,
        ];
    }

    public static function forRequest(
        mixed $budget,
        mixed $people,
        ?Location $area,
        mixed $serviceTime,
        ?string $deliveryType,
        CarbonInterface $now,
    ): ?self {
        $budget = is_numeric($budget) ? (int) $budget : null;
        $people = is_numeric($people) ? (int) $people : null;
        $serviceTime = is_string($serviceTime) && preg_match('/^\d{2}:\d{2}$/', $serviceTime) ? $serviceTime : null;

        if ($budget === null || $budget <= 0 || $people === null || $people < 1 || $people > 10 || $serviceTime === null) {
            return null;
        }

        if ($area === null) {
            return null;
        }

        if ($deliveryType !== null && ! in_array($deliveryType, DeliveryRule::TYPES, true)) {
            $deliveryType = null;
        }

        $serviceMoment = $now->copy()->setTimeFromTimeString($serviceTime.':00');

        if ($serviceMoment->lessThanOrEqualTo($now)) {
            return null;
        }

        return new self(
            $budget,
            $people,
            $area,
            $serviceTime,
            $deliveryType,
            $now,
            $serviceMoment,
        );
    }

    public function run(): array
    {
        $warungs = Warung::with([
            'categories',
            'operatingHours',
            'deliveryRules' => fn ($q) => $q->with(['hours', 'location']),
            'mealCombinations' => fn ($q) => $q->with(['riceMenu', 'sideMenu', 'packageMenu']),
        ])
            ->where('status', Warung::STATUS_PUBLISHED)
            ->where('delivery_active', true)
            ->get();

        $targetRule = $this->resolveCoverage($warungs);

        $verified = [];
        $unconfirmed = [];
        $aboveBudget = [];

        foreach ($warungs as $warung) {
            $rule = $targetRule[$warung->id] ?? null;

            if (! $rule) {
                $this->failCounts[self::REASON_COVERAGE]++;
                continue;
            }

            if ($this->deliveryType && $rule->delivery_type !== $this->deliveryType) {
                $this->failCounts[self::REASON_COVERAGE]++;
                continue;
            }

            if (! $rule->is_served) {
                $this->failCounts[self::REASON_COVERAGE]++;
                continue;
            }

            if (! $rule->isVerified()) {
                $this->failCounts[self::REASON_RULE_UNVERIFIED]++;
            }

            if (! Schedule::isOpenAt($warung, $this->serviceMoment)
                || ! Schedule::isDeliveringAt($rule->id, $this->serviceMoment)) {
                $this->failCounts[self::REASON_SCHEDULE]++;
                continue;
            }

            foreach ($this->candidatesFor($warung) as $candidate) {
                $outcome = $this->evaluate($warung, $rule, $candidate);

                if ($outcome['state'] === 'verified') {
                    $verified[] = $outcome;
                } elseif ($outcome['state'] === 'unconfirmed') {
                    $unconfirmed[] = $outcome;
                } elseif ($outcome['state'] === 'above_budget') {
                    $aboveBudget[] = $outcome;
                }
            }
        }

        $verified = $this->sortAndLimit($verified);
        $unconfirmed = $this->sortAndLimit($unconfirmed);
        $aboveBudget = collect($aboveBudget)->sortBy(fn ($item) => $item['total'] ?? PHP_INT_MAX)->values();

        return [
            'verified' => $verified,
            'unconfirmed' => $unconfirmed,
            'aboveBudget' => $aboveBudget,
            'reasons' => $this->failCounts,
            'emptyReasons' => $this->emptyReasons(),
        ];
    }

    public function resolveCoverage(Collection $warungs): array
    {
        $resolved = [];

        foreach ($warungs as $warung) {
            $resolved[$warung->id] = Coverage::ruleFor($warung, $this->area);
        }

        return $resolved;
    }

    private function candidatesFor(Warung $warung): array
    {
        $candidates = [];

        foreach ($warung->mealCombinations as $combination) {
            $menus = $combination->menus()->values();

            if ($menus->count() !== $combination->menus()->count() || $menus->contains(fn ($menu) => ! $menu->is_active)) {
                continue;
            }

            if ($menus->contains(fn (Menu $menu) => (int) $menu->price <= 0)) {
                continue;
            }

            $candidates[] = [
                'key' => $combination->key(),
                'type' => $combination->type,
                'menus' => $menus,
            ];
        }

        return $candidates;
    }

    private function evaluate(Warung $warung, DeliveryRule $rule, array $candidate): array
    {
        $availability = [];
        $confirmedAt = null;

        foreach ($candidate['menus'] as $menu) {
            $record = $this->currentAvailability($menu);

            if (! $record) {
                $this->failCounts[self::REASON_MENU_NOT_UPDATED]++;

                return ['state' => 'skip'];
            }

            if ($record->status === MenuAvailability::STATUS_SOLD_OUT) {
                $this->failCounts[self::REASON_SOLD_OUT]++;

                return ['state' => 'skip'];
            }

            $availability[] = $record;
            $confirmedAt = $confirmedAt === null || $record->confirmed_at->lessThan($confirmedAt)
                ? $record->confirmed_at
                : $confirmedAt;
        }

        $perPerson = (int) $candidate['menus']->sum(fn (Menu $menu) => (int) $menu->price);
        $subtotal = $perPerson * $this->people;

        if ($subtotal < (int) $rule->minimum_subtotal) {
            $this->failCounts[self::REASON_MIN_ORDER]++;

            return ['state' => 'min_order'];
        }

        $deliveryFee = $rule->deliveryFeeAmount();
        $packagingTotal = (int) $rule->packaging_fee_per_person * $this->people;
        $orderFee = (int) $rule->order_fee;
        $knownTotal = $subtotal + $deliveryFee + $packagingTotal + $orderFee;

        $base = [
            'warung' => $warung,
            'rule' => $rule,
            'menus' => $candidate['menus'],
            'subtotal' => $subtotal,
            'per_person' => $perPerson,
            'delivery_fee' => $deliveryFee,
            'packaging_total' => $packagingTotal,
            'order_fee' => $orderFee,
            'confirmation_time' => $confirmedAt,
            'remaining' => $this->budget - $knownTotal,
            'total' => $knownTotal,
            'state' => 'verified',
        ];

        if (! $rule->feesKnown() || ! $rule->isVerified()) {
            if ($subtotal > $this->budget) {
                $this->failCounts[self::REASON_BUDGET]++;

                return ['state' => 'skip'];
            }

            $base['state'] = 'unconfirmed';

            return $base;
        }

        if ($knownTotal > $this->budget) {
            $this->failCounts[self::REASON_BUDGET]++;
            $base['state'] = 'above_budget';

            return $base;
        }

        return $base;
    }

    public function currentAvailability(Menu $menu): ?MenuAvailability
    {
        return $menu->availabilities()
            ->where('valid_from', '<=', $this->now)
            ->where('valid_until', '>', $this->now)
            ->where('valid_from', '<=', $this->serviceMoment)
            ->where('valid_until', '>', $this->serviceMoment)
            ->orderByDesc('confirmed_at')
            ->first();
    }

    private function sortAndLimit(array $items): Collection
    {
        $byWarung = [];

        foreach ($items as $item) {
            $byWarung[$item['warung']->id][] = $item;
        }

        $trimmed = [];

        foreach ($byWarung as $group) {
            $sorted = collect($group)->sort(function ($a, $b) {
                return [$a['total'], -$a['confirmation_time']->timestamp, $a['warung']->name, $a['menus']->first()->id]
                    <=>
                    [$b['total'], -$b['confirmation_time']->timestamp, $b['warung']->name, $b['menus']->first()->id];
            })->values();

            $trimmed[] = $sorted->take(3)->all();
        }

        $flat = collect($trimmed)->flatten(1)->values();

        return $flat->sort(function ($a, $b) {
            return [$a['total'], -$a['confirmation_time']->timestamp, $a['warung']->name, $a['menus']->first()->id]
                <=>
                [$b['total'], -$b['confirmation_time']->timestamp, $b['warung']->name, $b['menus']->first()->id];
        })->values();
    }

    public function emptyReasons(): array
    {
        $reasons = [];

        if ($this->failCounts[self::REASON_COVERAGE] > 0) {
            $reasons[] = 'Lokasi ini belum ada layanan antar terkonfirmasi dari warung terdaftar.';
        }
        if ($this->failCounts[self::REASON_SCHEDULE] > 0) {
            $reasons[] = 'Ada warung yang melayani tujuanmu, tetapi jadwal buka dan antar tidak mencakup pukul '.$this->serviceTime.'.';
        }
        if ($this->failCounts[self::REASON_MENU_NOT_UPDATED] > 0) {
            $reasons[] = 'Ada warung yang melayani tujuanmu, tetapi menu hari ini belum dikonfirmasi.';
        }
        if ($this->failCounts[self::REASON_SOLD_OUT] > 0) {
            $reasons[] = 'Menu yang cocok sedang berstatus habis hari ini.';
        }
        if ($this->failCounts[self::REASON_MIN_ORDER] > 0) {
            $reasons[] = 'Subtotal makanan belum memenuhi minimum pembelian warung.';
        }
        if ($this->failCounts[self::REASON_BUDGET] > 0) {
            $reasons[] = 'Total estimasi melebihi budget untuk '.$this->people.' orang.';
        }
        if ($this->failCounts[self::REASON_RULE_UNVERIFIED] > 0) {
            $reasons[] = 'Sebagian aturan tarif belum diverifikasi dalam 30 hari terakhir.';
        }

        if (empty($reasons)) {
            $reasons[] = 'Belum ada warung atau menu aktif yang cocok dengan pilihan ini.';
        }

        return $reasons;
    }
}
