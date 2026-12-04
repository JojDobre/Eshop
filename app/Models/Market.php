<?php

namespace App\Models;

use App\Core\Content\ShopLocales;
use App\Core\Markets\Markets;
use App\Core\Support\Currencies;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Trh: skupina krajín s vlastným jazykom, menou, adresou a cenami.
 *
 * @property int $id
 * @property string $name
 * @property string|null $url_code
 * @property string $locale
 * @property string $currency
 * @property list<string>|null $countries
 * @property string|float $price_adjustment
 * @property bool $is_default
 * @property bool $is_active
 * @property int $position
 */
class Market extends Model
{
    /** Tvar predpony v adrese: „de“ alebo „en-de“. */
    public const URL_CODE_PATTERN = '/^[a-z]{2}(-[a-z]{2})?$/';

    protected $guarded = [];

    protected $attributes = [
        'price_adjustment' => 0,
        'is_default' => false,
        'is_active' => true,
        'position' => 0,
    ];

    protected static function booted(): void
    {
        // Po zmene trhov sa načítajú znova (jazyky obchodu, adresy).
        $refresh = function (): void {
            app(Markets::class)->refresh();
            app(ShopLocales::class)->refresh();
        };

        static::saved($refresh);
        static::deleted($refresh);
    }

    protected function casts(): array
    {
        return [
            'countries' => 'array',
            'price_adjustment' => 'decimal:2',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
            'position' => 'integer',
        ];
    }

    /**
     * @param  Builder<Market>  $query
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderByDesc('is_default')->orderBy('position')->orderBy('id');
    }

    /**
     * Krajiny trhu (veľké písmená, bez prázdnych).
     *
     * @return list<string>
     */
    public function countryCodes(): array
    {
        return array_values(array_unique(array_map('strtoupper', array_filter($this->countries ?? [], 'is_string'))));
    }

    public function hasCountry(?string $country): bool
    {
        $countries = $this->countryCodes();

        return $countries === [] || in_array(strtoupper((string) $country), $countries, true);
    }

    /** Krátke označenie do prepínača (prvá krajina, inak jazyk). */
    public function shortLabel(): string
    {
        return $this->countryCodes()[0] ?? strtoupper($this->locale);
    }

    /** Kód pre hreflang, napr. „de-DE“ (jazyk a krajina, ak má trh jedinú krajinu). */
    public function hreflang(): string
    {
        $countries = $this->countryCodes();

        return count($countries) === 1 ? $this->locale.'-'.$countries[0] : $this->locale;
    }

    public function hasAdjustment(): bool
    {
        return (float) $this->price_adjustment !== 0.0;
    }

    /**
     * Bežná cena upravená o percentá trhu, so zaokrúhlením meny trhu.
     */
    public function adjust(int $amount): int
    {
        if (! $this->hasAdjustment() || $amount <= 0) {
            return $amount;
        }

        $adjusted = (int) round($amount * (100 + (float) $this->price_adjustment) / 100);

        return app(Currencies::class)->round(max(0, $adjusted), $this->currency);
    }
}
