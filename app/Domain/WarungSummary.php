<?php

namespace App\Domain;

use App\Models\DeliveryRule;
use App\Models\Location;
use App\Models\Menu;
use App\Models\MenuAvailability;
use App\Models\OperatingHour;
use App\Models\Warung;
use Carbon\CarbonInterface;

class WarungSummary
{
    public static function for(Warung $warung, ?Location $area, CarbonInterface $now): array
    {
        $rule = $area
            ? Coverage::ruleFor($warung, $area)
            : $warung->deliveryRules->firstWhere('is_served', true);

        $open = Schedule::isOpenAt($warung, $now);
        $delivering = $rule !== null && Schedule::isDeliveringAt($rule->id, $now);

        $available = $warung->menus
            ->where('is_active', true)
            ->filter(fn (Menu $menu) => self::currentRecord($menu, $now)?->status === MenuAvailability::STATUS_AVAILABLE);

        $stale = $warung->menus
            ->where('is_active', true)
            ->filter(fn (Menu $menu) => self::currentRecord($menu, $now) === null)
            ->count();

        $soldOut = $warung->menus
            ->where('is_active', true)
            ->filter(fn (Menu $menu) => self::currentRecord($menu, $now)?->status === MenuAvailability::STATUS_SOLD_OUT)
            ->count();

        $lastConfirmed = $available
            ->map(fn (Menu $menu) => self::currentRecord($menu, $now)?->confirmed_at)
            ->filter()
            ->sortDesc()
            ->first();

        return [
            'is_open' => $open && $delivering,
            'open_but_not_delivering' => $open && ! $delivering,
            'status_label' => self::statusLabel($open, $delivering),
            'status_tone' => ($open && $delivering) ? 'ok' : (($open && ! $delivering) ? 'warn' : 'bad'),
            'rule' => $rule,
            'available_count' => $available->count(),
            'price_from' => $available->min('price'),
            'stale_count' => $stale,
            'sold_out_count' => $soldOut,
            'delivery_label' => self::deliveryLabel($rule),
            'fee_label' => self::feeLabel($rule),
            'today_label' => self::todayLabel($warung, $now),
            'next_open' => self::nextOpening($warung, $now),
            'last_confirmed' => $lastConfirmed,
        ];
    }

    public static function currentRecord(Menu $menu, CarbonInterface $now): ?MenuAvailability
    {
        return $menu->availabilities->first(fn (MenuAvailability $record) => $record->isCurrentAt($now));
    }

    public static function statusLabel(bool $open, bool $delivering): string
    {
        if ($open && $delivering) {
            return 'Buka sekarang';
        }

        if ($open && ! $delivering) {
            return 'Buka, antar sedang tutup';
        }

        return 'Tutup sekarang';
    }

    public static function deliveryLabel(?DeliveryRule $rule): ?string
    {
        if (! $rule) {
            return null;
        }

        return $rule->delivery_type === 'mandiri' ? 'Kurir warung' : 'Pihak ketiga';
    }

    public static function feeLabel(?DeliveryRule $rule): ?string
    {
        if (! $rule) {
            return null;
        }

        return match ($rule->delivery_fee_type) {
            DeliveryRule::FEE_FREE => 'Ongkir gratis',
            DeliveryRule::FEE_FIXED => 'Ongkir Rp'.number_format($rule->delivery_fee, 0, ',', '.'),
            default => 'Ongkir perlu konfirmasi',
        };
    }

    public static function todayLabel(Warung $warung, CarbonInterface $now): string
    {
        $hour = $warung->operatingHours->firstWhere('day', $now->dayOfWeekIso);

        if (! $hour || $hour->is_closed) {
            return 'Tutup hari ini';
        }

        if ($hour->is_24h) {
            return 'Buka 24 jam';
        }

        return 'Hari ini '.substr($hour->open_time, 0, 5).' - '.substr($hour->close_time, 0, 5);
    }

    public static function nextOpening(Warung $warung, CarbonInterface $now): ?string
    {
        for ($offset = 1; $offset <= 7; $offset++) {
            $day = (($now->dayOfWeekIso - 1 + $offset) % 7) + 1;
            $hour = $warung->operatingHours->firstWhere('day', $day);

            if (! $hour || $hour->is_closed) {
                continue;
            }

            $label = $offset === 1 ? 'besok' : OperatingHour::DAYS[$day];

            if ($hour->is_24h) {
                return 'Buka '.$label.' 24 jam';
            }

            return 'Buka '.$label.' '.substr($hour->open_time, 0, 5);
        }

        return null;
    }
}
