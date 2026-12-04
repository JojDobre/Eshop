<?php

namespace App\Http\Middleware;

use App\Core\Content\ShopLocales;
use App\Core\Markets\Markets;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Predpona jazyka v adrese obchodu (/en/produkt/…): odstráni ju pred smerovaním,
 * takže moduly registrujú trasy iba raz. Jazyk si zapamätá v atribúte požiadavky.
 * Pri zapnutých trhoch je predpona predponou trhu (/de/…) a určuje jazyk aj trh.
 */
class ResolveLocalePrefix
{
    public const ATTRIBUTE = 'eshop.locale';

    public const MARKET_ATTRIBUTE = 'eshop.market';

    public function __construct(private readonly ShopLocales $locales, private readonly Markets $markets) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->markets->enabled()) {
            return $this->handleMarket($request, $next);
        }

        $path = $request->getPathInfo();

        if (! preg_match('#^/([a-z]{2})(/.*)?$#', $path, $match) || ! $this->locales->isMultilingual()) {
            return $next($request);
        }

        $locale = $this->locales->fromUrlCode($match[1]);

        if ($locale === null) {
            return $next($request);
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
            return $next($request);
        }

        $market = $this->markets->forUrlCode($match[1]);

        if ($market === null) {
            return $next($request);
        }

        $localized = $this->stripped($request, ($match[2] ?? '') !== '' ? $match[2] : '/', $market->locale);
        $localized->attributes->set(self::MARKET_ATTRIBUTE, $market->id);

        return $next($localized);
    }

    private function stripped(Request $request, string $rest, string $locale): Request
    {
        $server = $request->server->all();
        $server['REQUEST_URI'] = $request->getBaseUrl().$rest.$this->query($request);

        $localized = $request->duplicate(server: $server);
        $localized->attributes->set(self::ATTRIBUTE, $locale);
        app()->instance('request', $localized);

        return $localized;
    }

    private function query(Request $request): string
    {
        $query = $request->getQueryString();

        return $query ? '?'.$query : '';
    }
}
