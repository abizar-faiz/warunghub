<?php

namespace App\Domain;

use App\Models\DeliveryDestination;
use App\Models\DeliveryRule;
use App\Models\Location;
use App\Models\Warung;
use Illuminate\Support\Collection;

class Coverage
{
    public static function rulesFor(Warung $warung, ?Location $area): Collection
    {
        if (! $area) {
            return collect();
        }

        $ancestryIds = collect($area->ancestry())->pluck('id')->all();

        return $warung->deliveryRules->filter(function (DeliveryRule $rule) use ($ancestryIds) {
            return $rule->target_type === 'location'
                && $rule->location_id !== null
                && in_array($rule->location_id, $ancestryIds, true);
        });
    }

    public static function ruleFor(Warung $warung, ?Location $area): ?DeliveryRule
    {
        return self::mostSpecific(self::rulesFor($warung, $area));
    }

    public static function mostSpecific(Collection $rules): ?DeliveryRule
    {
        return $rules
            ->sortByDesc(fn (DeliveryRule $rule) => $rule->location?->depth() ?? 0)
            ->first();
    }

    public static function warungsServing(?Location $area): Collection
    {
        if (! $area) {
            return collect();
        }

        $ancestryIds = collect($area->ancestry())->pluck('id')->all();

        return Warung::with(['categories', 'deliveryRules.location', 'deliveryRules.hours', 'menus.availabilities', 'operatingHours'])
            ->where('status', Warung::STATUS_PUBLISHED)
            ->where('delivery_active', true)
            ->whereHas('deliveryRules', fn ($q) => $q
                ->where('target_type', 'location')
                ->whereIn('location_id', $ancestryIds))
            ->orderBy('name')
            ->orderBy('id')
            ->get()
            ->filter(fn (Warung $warung) => (bool) self::ruleFor($warung, $area)?->is_served)
            ->values();
    }

    public static function ruleTypeLabel(?DeliveryRule $rule): string
    {
        if (! $rule) {
            return 'Belum ada layanan';
        }

        return $rule->delivery_type === 'mandiri' ? 'Kurir warung' : 'Pihak ketiga';
    }
}
