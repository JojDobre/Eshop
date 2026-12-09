<?php

namespace App\Core\Content;

use App\Core\Markets\MarketContext;
use App\Core\Markets\Markets;
use App\Models\Market;
use Closure;
use Illuminate\Routing\Route;

/**
 * Predpona jazyka v odkazoch obchodu. Odkazy na trasy obchodu (označené middlewarom
 * jazyka obchodu) dostanú predponu aktuálneho jazyka, ak nie je predvolený, a preložené
 * časti adresy (lang/{jazyk}/urls.php, napr. /en/cart namiesto /en/kosik).
 * Pri zapnutých trhoch je predpona predponou trhu (hlavný trh ju nemá).
 */
class LocalizedUrls
{
    /** @var list<string> Middleware, podľa ktorých sa pozná trasa obchodu. */
    private array $markers = [];

    private ?string $forced = null;

    private ?Market $forcedMarket = null;

    public function __construct(
        private readonly ShopLocales $locales,
        private readonly ContentLocale $content,
        private readonly LocalizedSegments $segments,
    ) {}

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
     * Pri trhoch sa použije aktuálny trh, ak má rovnaký jazyk, inak prvý trh v tomto jazyku.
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
            $market = $current !== null && $current->locale === $locale ? $current : $markets->forLocale($locale);
        }

        return $this->with($locale, $market, $callback);
    }

    /**
     * Vytvorí odkazy pre konkrétny trh (jeho jazyk a predponu).
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function inMarket(Market $market, Closure $callback): mixed
    {
        return $this->with($market->locale, $market, $callback);
    }

    /**
     * Úprava cesty pri tvorbe odkazu (URL::formatPathUsing): preložené časti adresy (/kosik → /cart)
     * a predpona jazyka.
     */
    public function formatPath(string $path, ?Route $route): string
    {
        if ($route === null || ! $this->isLocalizedRoute($route)) {
            return $path;
        }

        // Cesta môže obsahovať základ inštalácie v podadresári (napr. /obchod/produkt/x).
        $base = rtrim((string) parse_url((string) config('app.url'), PHP_URL_PATH), '/');
        $relative = $base !== '' && str_starts_with($path, $base) ? substr($path, strlen($base)) : $path;
        $relative = $this->segments->localize($route->uri(), $relative === '' ? '/' : $relative, $this->localeForLinks());

        $prefix = $this->prefix();

        if ($prefix !== null) {
            $relative = $prefix.($relative === '/' ? '' : $relative);
        }

        return $base.$relative;
    }

    /**
     * Interná (slovenská) cesta pre adresu v danom jazyku, napr. /cart → /kosik; null = adresa nie je preložená.
     */
    public function internalPath(string $path, string $locale): ?string
    {
        return $this->segments->delocalize($path, $locale, fn (Route $route) => $this->isLocalizedRoute($route));
    }

    /** Jazyk, v ktorom sa tvoria časti adresy (pri trhoch jazyk trhu). */
    private function localeForLinks(): string
    {
        $markets = app(Markets::class);

        if ($markets->enabled()) {
            $market = $this->forcedMarket ?? app(MarketContext::class)->current() ?? $markets->default();

            if ($market !== null) {
                return $market->locale;
            }
        }

        return $this->current();
    }

    /**
     * Adresa aktuálnej stránky v jej jazyku (bez parametrov dopytu), napr. /en/category/coffee.
     * Na rozdiel od url()->current() zachová predponu jazyka aj preložené časti adresy.
     */
    public function currentUrl(): string
    {
        $request = app('request');
        $route = $request->route();

        if ($route instanceof Route && $this->isLocalizedRoute($route)) {
            $path = $this->formatPath('/'.ltrim($request->getPathInfo(), '/'), $route);

            return rtrim($request->getSchemeAndHttpHost().rtrim($request->getBaseUrl(), '/').$path, '/');
        }

        return url()->current();
    }

    /** Predpona pre práve tvorené odkazy (null = bez predpony). */
    private function prefix(): ?string
    {
        $markets = app(Markets::class);

        if ($markets->enabled()) {
            $market = $this->forcedMarket ?? app(MarketContext::class)->current() ?? $markets->default();

            return $market === null || $market->is_default || $market->url_code === null ? null : '/'.$market->url_code;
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
