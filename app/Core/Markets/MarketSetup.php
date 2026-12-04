<?php

namespace App\Core\Markets;

use App\Core\Content\ShopLocales;
use App\Models\Market;
use App\Settings\GeneralSettings;

/**
 * Zapnutie a vypnutie trhov. Hlavný trh má vždy predvolený jazyk a menu obchodu
 * (v nich sa zadávajú texty a bežné ceny).
 */
class MarketSetup
{
    public function __construct(private readonly Markets $markets, private readonly GeneralSettings $settings) {}

    public function enable(): void
    {
        $this->ensureDefault();

        $this->settings->markets_enabled = true;
        $this->settings->save();
        $this->refresh();
    }

    public function disable(): void
    {
        $this->settings->markets_enabled = false;
        $this->settings->save();
        $this->refresh();
    }

    /**
     * Hlavný trh podľa nastavení obchodu (vytvorí ho, ak chýba; zladí jazyk a menu).
     */
    public function ensureDefault(): Market
    {
        $market = Market::query()->where('is_default', true)->first();

        if ($market === null) {
            $market = Market::query()->create([
                'name' => __('countries.'.$this->settings->country),
                'locale' => $this->settings->default_locale,
                'currency' => $this->settings->default_currency,
                'countries' => [$this->settings->country],
                'is_default' => true,
                'is_active' => true,
            ]);
        }

        $this->syncDefault();

        return $market->refresh();
    }

    /** Po zmene predvoleného jazyka alebo meny obchodu sa zmení aj hlavný trh. */
    public function syncDefault(): void
    {
        Market::query()->where('is_default', true)->update([
            'locale' => $this->settings->default_locale,
            'currency' => $this->settings->default_currency,
            'url_code' => null,
            'is_active' => true,
        ]);

        $this->refresh();
    }

    public function refresh(): void
    {
        $this->markets->refresh();
        app(ShopLocales::class)->refresh();
    }
}
