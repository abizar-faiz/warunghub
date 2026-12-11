<?php

namespace App\Domain;

use App\Models\AnalyticsEvent;

class Analytics
{
    public static function record(string $name, array $attributes = []): void
    {
        AnalyticsEvent::create([
            'name' => $name,
            'session_id' => self::sessionId(),
            ...$attributes,
        ]);
    }

    public static function sessionId(): string
    {
        $request = request();

        if (! $request->hasSession()) {
            return 'anon';
        }

        return $request->session()->getId();
    }

    public static function budgetBucket(?int $budget): ?int
    {
        if ($budget === null) {
            return null;
        }

        return (int) (floor($budget / 10000) * 10000);
    }
}
