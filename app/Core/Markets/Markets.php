<?php

namespace App\Core\Markets;

use App\Core\Installer\Installation;
use App\Models\Market;
use App\Settings\GeneralSettings;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Trhy obchodu. Keď sú trhy vypnuté, obchod pracuje s jazykmi a menami ako doteraz.
 */
class Markets
{
    /** @var Collection<int, Market>|null */
    private ?Collection $active = null;

    private ?bool $enabled = null;

    /** Sú trhy zapnuté (zapnuté v nastaveniach a existuje aktívny hlavný trh)? */
    public function enabled(): bool
    {
        if ($this->enabled !== null) {
            return $this->enabled;
        }

        try {
            $this->enabled = app(Installation::class)->isInstalled()
                && app(GeneralSettings::class)->markets_enabled
                && $this->default() !== null;
        } catch (Throwable) {
            $this->enabled = false;
        }

        return $this->enabled;
    }

    /**
     * Aktívne trhy, hlavný je prvý.
     *
     * @return Collection<int, Market>
     */
    public function active(): Collection
    {
        if ($this->active !== null) {
            return $this->active;
        }

        try {
            $this->active = app(Installation::class)->isInstalled() && Schema::hasTable('markets')
                ? Market::query()->where('is_active', true)->ordered()->get()
                : collect();
        } catch (Throwable) {
            $this->active = collect();
        }

        return $this->active;
    }

    public function default(): ?Market
    {
        return $this->active()->firstWhere('is_default', true);
    }

    public function find(?int $id): ?Market
    {
        return $id === null ? null : $this->active()->firstWhere('id', $id);
    }

    /** Trh podľa predpony v adrese. */
    public function forUrlCode(string $code): ?Market
    {
        return $this->active()->first(fn (Market $market) => ! $market->is_default && $market->url_code === $code);
    }

    /** Trh v danom jazyku: najprv trh s týmto hlavným jazykom, potom trh, ktorý jazyk ponúka. */
    public function forLocale(string $locale): ?Market
    {
        return $this->active()->firstWhere('locale', $locale)
            ?? $this->active()->first(fn (Market $market) => $market->hasLocale($locale));
    }

    /** Trh, do ktorého patrí krajina (pre odporúčanie trhu zákazníkovi). */
    public function forCountry(string $country): ?Market
    {
        $country = strtoupper($country);

        return $this->active()->first(fn (Market $market) => in_array($country, $market->countryCodes(), true));
    }

    /**
     * Krajiny, ktoré sa ponúknu zákazníkovi (pokladňa, adresy): krajiny aktuálneho trhu, inak všetky.
     *
     * @return list<string>
     */
    public function countries(): array
    {
        /** @var list<string> $all */
        $all = config('eshop.countries');
        $market = app(MarketContext::class)->current();
        $codes = $market === null ? [] : array_values(array_filter($market->countryCodes(), fn (string $code) => in_array($code, $all, true)));

        return $codes === [] ? $all : $codes;
    }

    /** Vynúti nové načítanie (po zmene trhov alebo nastavení). */
    public function refresh(): void
    {
        $this->active = null;
        $this->enabled = null;
    }
}
