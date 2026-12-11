<?php

namespace App\Domain;

use App\Models\DeliveryHour;
use App\Models\OperatingHour;
use App\Models\ScheduleException;
use App\Models\Warung;
use Carbon\CarbonInterface;

class Schedule
{
    public static function dayNumber(CarbonInterface $moment): int
    {
        return $moment->dayOfWeekIso;
    }

    public static function isOpenAt(Warung $warung, CarbonInterface $moment): bool
    {
        $day = self::dayNumber($moment);
        $minute = $moment->hour * 60 + $moment->minute;

        $exception = ScheduleException::where('warung_id', $warung->id)
            ->whereNull('delivery_rule_id')
            ->whereDate('date', $moment->toDateString())
            ->first();

        if ($exception) {
            return ! $exception->is_closed
                && self::withinWindow($minute, $exception->open_time, $exception->close_time, false);
        }

        $hour = $warung->operatingHours->firstWhere('day', $day);

        if (! $hour || $hour->is_closed) {
            return false;
        }

        return self::withinWindow($minute, $hour->open_time, $hour->close_time, $hour->is_24h);
    }

    public static function isDeliveringAt(int $ruleId, CarbonInterface $moment): bool
    {
        $day = self::dayNumber($moment);
        $minute = $moment->hour * 60 + $moment->minute;

        $exception = ScheduleException::where('delivery_rule_id', $ruleId)
            ->whereDate('date', $moment->toDateString())
            ->first();

        if ($exception) {
            return ! $exception->is_closed
                && self::withinWindow($minute, $exception->open_time, $exception->close_time, false);
        }

        $hour = DeliveryHour::where('delivery_rule_id', $ruleId)->where('day', $day)->first();

        if (! $hour || $hour->is_closed) {
            return false;
        }

        return self::withinWindow($minute, $hour->open_time, $hour->close_time, $hour->is_24h);
    }

    public static function withinWindow(int $minute, ?string $open, ?string $close, bool $is24h): bool
    {
        if ($is24h) {
            return true;
        }

        if (blank($open) || blank($close)) {
            return false;
        }

        $openMinute = Warung::minutes($open);
        $closeMinute = Warung::minutes($close);

        if ($openMinute === $closeMinute) {
            return false;
        }

        if ($closeMinute < $openMinute) {
            return $minute >= $openMinute || $minute < $closeMinute;
        }

        return $minute >= $openMinute && $minute < $closeMinute;
    }

    public static function label(?string $open, ?string $close, bool $is24h): string
    {
        if ($is24h) {
            return 'Buka 24 jam';
        }

        if (blank($open) || blank($close)) {
            return 'Tutup';
        }

        return substr($open, 0, 5).' - '.substr($close, 0, 5);
    }
}
