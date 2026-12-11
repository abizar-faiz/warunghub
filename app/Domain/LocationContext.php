<?php

namespace App\Domain;

use App\Models\Location;
use Illuminate\Http\Request;

class LocationContext
{
    public const SESSION_POINT = 'gps_point';
    public const SESSION_AREA = 'gps_area_id';
    public const PRECISION = 6;

    public const SOURCE_GPS = 'gps';
    public const SOURCE_SESSION = 'session';
    public const SOURCE_NONE = 'none';

    public static function resolve(Request $request): array
    {
        if ($request->boolean('lupa')) {
            self::forget($request);

            return self::result(null, null, self::SOURCE_NONE);
        }

        if ($request->filled('lat') && $request->filled('lng')) {
            $point = self::point((float) $request->input('lat'), (float) $request->input('lng'));
            $area = self::areaFor($point);

            $request->session()->put(self::SESSION_POINT, $point);
            $request->session()->put(self::SESSION_AREA, $area?->id);

            return self::result($point, $area, self::SOURCE_GPS);
        }

        $point = $request->session()->get(self::SESSION_POINT);

        if (! is_array($point) || ! isset($point['lat'], $point['lng'])) {
            return self::result(null, null, self::SOURCE_NONE);
        }

        $areaId = $request->session()->get(self::SESSION_AREA);
        $area = $areaId ? Location::with('parent')->find($areaId) : null;

        return self::result($point, $area, self::SOURCE_SESSION);
    }

    public static function forget(Request $request): void
    {
        $request->session()->forget([self::SESSION_POINT, self::SESSION_AREA]);
    }

    public static function point(float $lat, float $lng): array
    {
        return [
            'lat' => round($lat, self::PRECISION),
            'lng' => round($lng, self::PRECISION),
        ];
    }

    public static function pointLabel(?array $point): ?string
    {
        if (! $point) {
            return null;
        }

        return number_format($point['lat'], self::PRECISION, '.', '').', '.number_format($point['lng'], self::PRECISION, '.', '');
    }

    public static function areaFor(?array $point): ?Location
    {
        if (! $point) {
            return null;
        }

        $match = Location::where('type', Location::TYPE_KELURAHAN)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->whereNotNull('radius_km')
            ->get()
            ->map(fn (Location $area) => [
                'area' => $area,
                'distance' => Geo::distanceKm($point['lat'], $point['lng'], $area->latitude, $area->longitude),
            ])
            ->filter(fn (array $row) => $row['distance'] <= $row['area']->radius_km)
            ->sortBy('distance')
            ->first();

        return $match ? $match['area'] : null;
    }

    public static function knownAreas(): array
    {
        return Location::where('type', Location::TYPE_KELURAHAN)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->whereNotNull('radius_km')
            ->get()
            ->all();
    }

    private static function result(?array $point, ?Location $area, string $source): array
    {
        return [
            'point' => $point,
            'label' => self::pointLabel($point),
            'area' => $area,
            'source' => $source,
            'has_point' => $point !== null,
        ];
    }
}
