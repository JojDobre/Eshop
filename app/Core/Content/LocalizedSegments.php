<?php

namespace App\Core\Content;

use Closure;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Translation\Translator;

/**
 * Preložené časti adries obchodu: trasy sú v module definované po slovensky (/kosik, /produkt/{slug})
 * a pre ostatné jazyky sa ich pevné časti preložia podľa lang/{jazyk}/urls.php (/cart, /product/{slug}).
 *
 * Prekladajú sa iba pevné časti trasy, nie parametre (produkt so slugom „kosik“ ostane /product/kosik).
 * Slovenské adresy fungujú vo všetkých jazykoch aj naďalej (staré odkazy, záložky).
 */
class LocalizedSegments
{
    /** @var array<string, array<string, string>> jazyk => [slovenská časť => preklad] */
    private array $dictionaries = [];

    /** @var list<Route>|null */
    private ?array $routes = null;

    public function __construct(private readonly Router $router, private readonly Translator $translator) {}

    /** Preklad pevných častí cesty podľa šablóny trasy (napr. „produkt/{slug}“). */
    public function localize(string $uri, string $path, string $locale): string
    {
        $dictionary = $this->dictionary($locale);

        if ($dictionary === []) {
            return $path;
        }

        $template = $this->split($uri);
        $segments = $this->split($path);

        foreach ($template as $index => $part) {
            if (isset($segments[$index]) && ! str_contains($part, '{') && $segments[$index] === $part && isset($dictionary[$part])) {
                $segments[$index] = $dictionary[$part];
            }
        }

        return '/'.implode('/', $segments);
    }

    /**
     * Slovenská (interná) cesta pre preloženú adresu. Null = adresa nemá preložené časti.
     *
     * @param  Closure(Route): bool  $isShopRoute
     */
    public function delocalize(string $path, string $locale, Closure $isShopRoute): ?string
    {
        $dictionary = $this->dictionary($locale);

        if ($dictionary === []) {
            return null;
        }

        $segments = $this->split($path);
        $best = null;
        $bestScore = -1;

        foreach ($this->routes($isShopRoute) as $route) {
            $template = $this->split($route->uri());

            if (count($template) !== count($segments)) {
                continue;
            }

            $internal = $segments;
            $score = 0;
            $translated = false;

            foreach ($template as $index => $part) {
                if (str_contains($part, '{')) {
                    continue;
                }

                $localized = $dictionary[$part] ?? $part;

                if ($segments[$index] !== $localized) {
                    continue 2;
                }

                $internal[$index] = $part;
                $translated = $translated || $localized !== $part;
                $score++;
            }

            // Viac zhodných pevných častí vyhráva (/blog/category/x pred /blog/{slug}).
            if ($translated && $score > $bestScore) {
                $best = $internal;
                $bestScore = $score;
            }
        }

        return $best === null ? null : '/'.implode('/', $best);
    }

    /**
     * Preklady častí adries pre jazyk (bez náhradného jazyka – chýbajúci preklad = slovenská časť).
     *
     * @return array<string, string>
     */
    public function dictionary(string $locale): array
    {
        if (! array_key_exists($locale, $this->dictionaries)) {
            $lines = $this->translator->getLoader()->load($locale, 'urls');
            $this->dictionaries[$locale] = array_filter(
                is_array($lines) ? $lines : [],
                fn ($value, $key) => is_string($key) && is_string($value) && $value !== '' && $value !== $key,
                ARRAY_FILTER_USE_BOTH,
            );
        }

        return $this->dictionaries[$locale];
    }

    /**
     * @param  Closure(Route): bool  $isShopRoute
     * @return list<Route>
     */
    private function routes(Closure $isShopRoute): array
    {
        return $this->routes ??= array_values(array_filter($this->router->getRoutes()->getRoutes(), $isShopRoute));
    }

    /**
     * @return list<string>
     */
    private function split(string $path): array
    {
        return array_values(array_filter(explode('/', trim($path, '/')), fn (string $part) => $part !== ''));
    }
}
