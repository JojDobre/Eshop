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
 * @property list<string>|null $locales
 * @property string $currency
 * @property list<string>|null $currencies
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
            'locales' => 'array',
            'currencies' => 'array',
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

    /**
     * Jazyky trhu, hlavný je prvý.
     *
     * @return list<string>
     */
    public function localeList(): array
    {
        return array_values(array_unique([$this->locale, ...array_filter($this->locales ?? [], fn ($locale) => is_string($locale) && $locale !== '')]));
    }

    public function hasLocale(string $locale): bool
    {
        return in_array($locale, $this->localeList(), true);
    }

    /**
     * Meny trhu, hlavná je prvá (iba meny s kurzom – ceny sa musia dať prepočítať).
     *
     * @return list<string>
     */
    public function currencyList(): array
    {
        $currencies = app(Currencies::class);
        $others = array_filter($this->currencies ?? [], fn ($currency) => is_string($currency) && $currencies->hasRate(strtoupper($currency)));

        return array_values(array_unique([$this->currency, ...array_map('strtoupper', $others)]));
    }

    public function hasCurrency(string $currency): bool
    {
        return in_array(strtoupper($currency), $this->currencyList(), true);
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
