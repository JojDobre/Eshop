<?php

namespace App\Http\Middleware;

use App\Core\Content\LocalizedUrls;
use App\Core\Content\ShopLocales;
use App\Core\Markets\Markets;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Predpona jazyka v adrese obchodu (/en/produkt/…): odstráni ju pred smerovaním,
 * takže moduly registrujú trasy iba raz. Jazyk si zapamätá v atribúte požiadavky.
 * Pri zapnutých trhoch je predpona predponou trhu (/de/…) a určuje jazyk aj trh.
 * Preložené časti adresy (/en/cart) sa zmenia na interné slovenské (/kosik), pozri LocalizedSegments.
 */
class ResolveLocalePrefix
{
    public const ATTRIBUTE = 'eshop.locale';

    public const MARKET_ATTRIBUTE = 'eshop.market';

    public function __construct(
        private readonly ShopLocales $locales,
        private readonly Markets $markets,
        private readonly LocalizedUrls $urls,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->markets->enabled()) {
            return $this->handleMarket($request, $next);
        }

        $path = $request->getPathInfo();

        if (! preg_match('#^/([a-z]{2})(/.*)?$#', $path, $match) || ! $this->locales->isMultilingual()) {
            return $next($this->unprefixed($request, $path));
        }

        $locale = $this->locales->fromUrlCode($match[1]);

        if ($locale === null) {
            return $next($this->unprefixed($request, $path));
        }

        $rest = ($match[2] ?? '') !== '' ? $match[2] : '/';

        // Predvolený jazyk nemá predponu – presmerovanie na jedinú adresu (bez duplicitného obsahu).
        if ($locale === $this->locales->default()) {
            return redirect()->to($request->getBaseUrl().$rest.$this->query($request), 301);
        }

        return $next($this->stripped($request, $rest, $locale));
    }

    private function handleMarket(Request $request, Closure $next): Response
    {
        if (! preg_match('#^/([a-z]{2}(?:-[a-z]{2})?)(/.*)?$#', $request->getPathInfo(), $match)) {
            return $next($this->unprefixed($request, $request->getPathInfo()));
        }

        $market = $this->markets->forUrlCode($match[1]);

        if ($market === null) {
            return $next($this->unprefixed($request, $request->getPathInfo()));
        }

        $localized = $this->stripped($request, ($match[2] ?? '') !== '' ? $match[2] : '/', $market->locale);
        $localized->attributes->set(self::MARKET_ATTRIBUTE, $market->id);

        return $next($localized);
    }

    private function stripped(Request $request, string $rest, string $locale): Request
    {
        $rest = $this->urls->internalPath($rest, $locale) ?? $rest;
        $localized = $this->withPath($request, $rest);
        $localized->attributes->set(self::ATTRIBUTE, $locale);

        return $localized;
    }

    /** Adresa bez predpony (predvolený jazyk alebo hlavný trh) s preloženými časťami (napr. /cart). */
    private function unprefixed(Request $request, string $path): Request
    {
        $internal = rescue(fn () => $this->urls->internalPath($path, $this->locales->default()), null, false);

        return $internal === null ? $request : $this->withPath($request, $internal);
    }

    private function withPath(Request $request, string $path): Request
    {
        $server = $request->server->all();
        $server['REQUEST_URI'] = $request->getBaseUrl().$path.$this->query($request);

        $rewritten = $request->duplicate(server: $server);
        app()->instance('request', $rewritten);

        return $rewritten;
    }

    private function query(Request $request): string
    {
        $query = $request->getQueryString();

        return $query ? '?'.$query : '';
    }
}
