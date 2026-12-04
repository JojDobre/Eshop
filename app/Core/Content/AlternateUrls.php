<?php

namespace App\Core\Content;

use App\Core\Markets\MarketContext;
use App\Core\Markets\Markets;
use App\Models\Market;
use Closure;
use Illuminate\Support\Facades\Route;
use Throwable;

/**
 * Adresy aktuálnej stránky v ostatných jazykoch (prepínač jazyka, hreflang).
 * Stránky s preloženou adresou (produkt, kategória) nastavia vlastný výpočet adresy.
 */
class AlternateUrls
{
    /** @var (Closure(string): ?string)|null */
    private ?Closure $resolver = null;

    public function __construct(private readonly ShopLocales $locales, private readonly LocalizedUrls $urls) {}

    /**
     * @param  Closure(string): ?string  $resolver  Adresa stránky v danom jazyku (null = stránka v jazyku nie je).
     */
    public function using(Closure $resolver): void
    {
        $this->resolver = $resolver;
    }

    /**
     * @return array<string, string> jazyk => adresa
     */
    public function all(): array
    {
        if (! $this->locales->isMultilingual()) {
            return [];
        }

        // Pri trhoch iba jazyky aktuálneho trhu (iné trhy sú v prepínači trhu).
        $locales = $this->locales->enabled();

        if (app(Markets::class)->enabled()) {
            $locales = app(MarketContext::class)->current()?->localeList() ?? [];

            if (count($locales) < 2) {
                return [];
            }
        }

        $route = Route::current();
        $urls = [];

        foreach ($locales as $locale) {
            try {
                $url = $this->urls->in($locale, function () use ($locale, $route): ?string {
                    if ($this->resolver !== null) {
                        return ($this->resolver)($locale);
                    }

                    return $route?->getName() ? route($route->getName(), $route->parameters()) : null;
                });
            } catch (Throwable) {
                $url = null;
            }

            if ($url !== null) {
                $urls[$locale] = $url;
            }
        }

        return $urls;
    }

    /**
     * Adresy aktuálnej stránky na ostatných trhoch (prepínač trhu, hreflang). Prázdne bez trhov.
     *
     * @return list<array{market: Market, url: string}>
     */
    public function markets(): array
    {
        $markets = app(Markets::class);

        if (! $markets->enabled() || $markets->active()->count() < 2) {
            return [];
        }

        $route = Route::current();
        $links = [];

        foreach ($markets->active() as $market) {
            try {
                $url = $this->urls->inMarket($market, function () use ($market, $route): ?string {
                    if ($this->resolver !== null) {
                        return ($this->resolver)($market->locale);
                    }

                    return $route?->getName() ? route($route->getName(), $route->parameters()) : null;
                });
            } catch (Throwable) {
                $url = null;
            }

            // Stránka bez prekladu v jazyku trhu: odkaz na úvodnú stránku trhu.
            $url ??= $this->urls->inMarket($market, fn () => route('storefront.home'));
            $links[] = ['market' => $market, 'url' => $url];
        }

        return $links;
    }
}
