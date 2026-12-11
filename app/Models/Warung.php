<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Warung extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_ARCHIVED = 'archived';

    protected $fillable = [
        'owner_id',
        'name',
        'slug',
        'description',
        'address',
        'location_id',
        'timezone',
        'whatsapp',
        'photo',
        'status',
        'delivery_active',
        'verified_at',
        'verification_requested_at',
        'version',
    ];

    protected $casts = [
        'delivery_active' => 'boolean',
        'verified_at' => 'datetime',
        'verification_requested_at' => 'datetime',
    ];

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function categories()
    {
        return $this->belongsToMany(Category::class, 'warung_categories');
    }

    public function menus()
    {
        return $this->hasMany(Menu::class)->orderBy('sort_order')->orderBy('name');
    }

    public function activeMenus()
    {
        return $this->menus()->where('is_active', true);
    }

    public function deliveryRules()
    {
        return $this->hasMany(DeliveryRule::class);
    }

    public function operatingHours()
    {
        return $this->hasMany(OperatingHour::class)->orderBy('day');
    }

    public function mealCombinations()
    {
        return $this->hasMany(MealCombination::class);
    }

    public function scheduleExceptions()
    {
        return $this->hasMany(ScheduleException::class);
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    public function isPubliclyVisible(): bool
    {
        return $this->isPublished() && $this->delivery_active;
    }

    public static function slugify(string $name, int $ignoreId = 0): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $counter = 1;

        while (self::where('slug', $slug)->where('id', '!=', $ignoreId)->exists()) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }

    public function normalizeWhatsapp(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);

        return str_starts_with($digits, '0') ? '62'.substr($digits, 1) : $digits;
    }

    public function publicationProblems(): array
    {
        $problems = [];

        foreach (['name', 'slug', 'description', 'address'] as $field) {
            if (blank($this->{$field})) {
                $problems[] = "Kolom {$field} wajib diisi.";
            }
        }

        if (! $this->location_id) {
            $problems[] = 'Wilayah wajib dipilih.';
        }

        if (blank($this->timezone)) {
            $problems[] = 'Zona waktu wajib diisi.';
        }

        if (strlen((string) $this->whatsapp) < 10) {
            $problems[] = 'Nomor WhatsApp tidak valid.';
        }

        if (! $this->delivery_active) {
            $problems[] = 'Delivery harus aktif.';
        }

        if ($this->categories()->count() === 0) {
            $problems[] = 'Minimal satu kategori wajib dipilih.';
        }

        if ($this->menus()->where('is_active', true)->where('price', '>', 0)->count() === 0) {
            $problems[] = 'Minimal satu menu aktif dengan harga lebih dari nol wajib ada.';
        }

        $servedRules = $this->deliveryRules()->where('is_served', true)->count();
        if ($servedRules === 0) {
            $problems[] = 'Minimal satu aturan cakupan yang dilayani wajib ada.';
        }

        $withoutMeal = $this->mealCombinations()
            ->where(fn ($q) => $q
                ->where(fn ($sub) => $sub
                    ->whereNotNull('package_menu_id')
                    ->whereHas('packageMenu', fn ($menu) => $menu->where('is_active', true)))
                ->orWhere(fn ($sub) => $sub
                    ->whereNotNull('rice_menu_id')
                    ->whereNotNull('side_menu_id')
                    ->whereHas('riceMenu', fn ($menu) => $menu->where('is_active', true))
                    ->whereHas('sideMenu', fn ($menu) => $menu->where('is_active', true))))
            ->doesntExist();

        if ($withoutMeal) {
            $problems[] = 'Minimal satu kombinasi makan aktif berupa paket satu orang atau pasangan nasi dan lauk wajib ada.';
        }

        $validPackage = $this->mealCombinations()
            ->whereNotNull('package_menu_id')
            ->whereHas('packageMenu', fn ($menu) => $menu
                ->where('is_active', true)
                ->where('menu_type', Menu::TYPE_PACKAGE))
            ->exists();

        $validPair = $this->mealCombinations()
            ->whereNotNull('rice_menu_id')
            ->whereNotNull('side_menu_id')
            ->whereHas('riceMenu', fn ($menu) => $menu->where('is_active', true)->where('menu_type', Menu::TYPE_RICE))
            ->whereHas('sideMenu', fn ($menu) => $menu->where('is_active', true)->where('menu_type', Menu::TYPE_SIDE))
            ->exists();

        if (! $validPackage && ! $validPair) {
            $problems[] = 'Kombinasi makan harus berupa menu paket satu orang, atau pasangan nasi dan lauk, bukan minuman atau camilan.';
        }

        $hours = $this->operatingHours()->get();
        if ($hours->count() < 7) {
            $problems[] = 'Jadwal operasional tujuh hari wajib lengkap.';
        }

        if (! $this->hasServiceIntersection()) {
            $problems[] = 'Minimal satu irisan jam layanan antara jam buka dan jam antar wajib ada.';
        }

        return $problems;
    }

    public function hasServiceIntersection(): bool
    {
        $rules = $this->deliveryRules()->where('is_served', true)->with('hours')->get();

        foreach ($rules as $rule) {
            foreach ($rule->hours as $deliveryHour) {
                $operating = $this->operatingHours()->where('day', $deliveryHour->day)->first();
                if (! $operating || $operating->is_closed || $deliveryHour->is_closed) {
                    continue;
                }
                if (self::windowsOverlap($operating, $deliveryHour)) {
                    return true;
                }
            }
        }

        return false;
    }

    public static function windowsOverlap(object $a, object $b): bool
    {
        $aOpen = $a->is_24h ? 0 : self::minutes($a->open_time);
        $aClose = $a->is_24h ? 1440 : self::minutes($a->close_time);
        $bOpen = $b->is_24h ? 0 : self::minutes($b->open_time);
        $bClose = $b->is_24h ? 1440 : self::minutes($b->close_time);

        $aRanges = $aClose <= $aOpen
            ? ($a->is_24h ? [[0, 1440]] : [[$aOpen, 1440], [0, $aClose]])
            : [[$aOpen, $aClose]];
        $bRanges = $bClose <= $bOpen
            ? ($b->is_24h ? [[0, 1440]] : [[$bOpen, 1440], [0, $bClose]])
            : [[$bOpen, $bClose]];

        foreach ($aRanges as [$aStart, $aEnd]) {
            foreach ($bRanges as [$bStart, $bEnd]) {
                if ($aStart < $bEnd && $bStart < $aEnd) {
                    return true;
                }
            }
        }

        return false;
    }

    public static function minutes(string $time): int
    {
        [$hour, $minute] = array_map('intval', explode(':', substr($time, 0, 5)));

        return $hour * 60 + $minute;
    }
}
