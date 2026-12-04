<?php

namespace App\Core\Content;

use App\Core\Markets\MarketContext;
use App\Core\Markets\Markets;
use App\Models\Market;
use Closure;
use Illuminate\Routing\Route;

/**
 * Predpona jazyka v odkazoch obchodu. Odkazy na trasy obchodu (označené middlewarom
 * jazyka obchodu) dostanú predponu aktuálneho jazyka, ak nie je predvolený.
 * Pri zapnutých trhoch je predpona predponou trhu (hlavný trh ju nemá).
 */
class LocalizedUrls
{
    /** @var list<string> Middleware, podľa ktorých sa pozná trasa obchodu. */
    private array $markers = [];

    private ?string $forced = null;

    private ?Market $forcedMarket = null;

    public function __construct(private readonly ShopLocales $locales, private readonly ContentLocale $content) {}

    public function markRoutesWith(string $middleware): void
    {
        $this->markers[] = $middleware;
    }

    /** Jazyk, pre ktorý sa práve tvoria odkazy. */
    public function current(): string
    {
        return $this->forced ?? $this->content->current();
    }

    /**
     * Vytvorí odkazy pre iný jazyk (napr. e-mail zákazníkovi v jeho jazyku, prepínač jazyka).
     * Pri trhoch sa použije aktuálny trh, ak jazyk ponúka, inak prvý trh v tomto jazyku.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function in(string $locale, Closure $callback): mixed
    {
        $market = null;
        $markets = app(Markets::class);

        if ($markets->enabled()) {
            $current = $this->forcedMarket ?? app(MarketContext::class)->current();
            $market = $current !== null && $current->hasLocale($locale) ? $current : $markets->forLocale($locale);
        }

        return $this->with($locale, $market, $callback);
    }

    /**
     * Vytvorí odkazy pre konkrétny trh (jeho predponu) v jazyku trhu (predvolene hlavnom).
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function inMarket(Market $market, Closure $callback, ?string $locale = null): mixed
    {
        return $this->with($locale !== null && $market->hasLocale($locale) ? $locale : $market->locale, $market, $callback);
    }

    /**
     * Úprava cesty pri tvorbe odkazu (URL::formatPathUsing).
     */
    public function formatPath(string $path, ?Route $route): string
    {
        if ($route === null || ! $this->isLocalizedRoute($route)) {
            return $path;
        }

        $prefix = $this->prefix();

        if ($prefix === null) {
            return $path;
        }

        // Cesta môže obsahovať základ inštalácie v podadresári (napr. /obchod/produkt/x).
        $base = rtrim((string) parse_url((string) config('app.url'), PHP_URL_PATH), '/');

        if ($base !== '' && str_starts_with($path, $base)) {
            return $base.$prefix.(substr($path, strlen($base)) === '/' ? '' : substr($path, strlen($base)));
        }

        return $prefix.($path === '/' ? '' : $path);
    }

    /** Predpona pre práve tvorené odkazy (null = bez predpony). */
    private function prefix(): ?string
    {
        $markets = app(Markets::class);

        if ($markets->enabled()) {
            $market = $this->forcedMarket ?? app(MarketContext::class)->current() ?? $markets->default();

            if ($market === null) {
                return null;
            }

            // Predpona trhu (hlavný trh ju nemá) a pri ďalšom jazyku trhu aj predpona jazyka: /de/en/…
            $prefix = $market->is_default || $market->url_code === null ? '' : '/'.$market->url_code;
            $locale = $this->current();

            if ($locale !== $market->locale && $market->hasLocale($locale)) {
                $prefix .= '/'.$this->locales->urlCode($locale);
            }

            return $prefix === '' ? null : $prefix;
        }

        $locale = $this->current();

        if ($locale === $this->locales->default() || ! $this->locales->isEnabled($locale)) {
            return null;
        }

        return '/'.$this->locales->urlCode($locale);
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    private function with(string $locale, ?Market $market, Closure $callback): mixed
    {
        [$previous, $previousMarket] = [$this->forced, $this->forcedMarket];
        $this->forced = $locale;
        $this->forcedMarket = $market;

        try {
            return $callback();
        } finally {
            [$this->forced, $this->forcedMarket] = [$previous, $previousMarket];
        }
    }

    private function isLocalizedRoute(Route $route): bool
    {
        if ($this->markers === []) {
            return false;
        }

        return array_intersect($this->markers, $route->middleware()) !== [];
    }
}
