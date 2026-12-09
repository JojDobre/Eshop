<?php

namespace Tests\Feature\Storefront;

use App\Core\Content\ShopLocales;
use App\Core\Events\EshopInstalled;
use App\Core\Themes\ThemeManager;
use App\Settings\GeneralSettings;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Modules\Catalog\Models\Product;
use Tests\Feature\Shop\ShopTestCase;

/**
 * Prejde odkazy obchodu v každom jazyku a v každej šablóne: každá stránka sa musí otvoriť
 * a nesmie zobraziť nepreložený kľúč textu (napr. „shop.cart.title“ alebo „theme::home.hero“).
 */
class StorefrontCrawlTest extends ShopTestCase
{
    private const LOCALES = ['sk', 'cs', 'en', 'de', 'es', 'fr', 'hr', 'hu', 'it', 'pl', 'ro', 'sl', 'uk'];

    private const THEMES = ['default', 'fresh', 'starter', 'farma', 'dielna', 'studio', 'esencia', 'butik', 'lupen', 'kapitola', 'dvor'];

    private int $visited = 0;

    protected function setUp(): void
    {
        parent::setUp();

        EshopInstalled::dispatch('sk', 'EUR', 'SK', true);
        $this->useShopLocales(self::LOCALES);
    }

    public function test_every_linked_page_opens_in_every_language(): void
    {
        foreach (self::LOCALES as $locale) {
            $prefix = $locale === 'sk' ? '' : '/'.app(ShopLocales::class)->urlCode($locale);
            $this->crawl($prefix.'/', $locale);
        }

        $this->assertGreaterThan(300, $this->visited);
    }

    public function test_every_linked_page_opens_in_every_theme(): void
    {
        foreach (self::THEMES as $theme) {
            $this->activate($theme);
            $this->crawl('/en/', $theme);
        }
    }

    /** Otvorí úvodnú stránku a všetky odkazy z nej (vrátane košíka s tovarom a pokladne). */
    private function crawl(string $start, string $label): void
    {
        $this->flushSession();
        $product = Product::query()->whereHas('prices')->where('stock_quantity', '>', 0)->firstOrFail();
        $this->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1]);

        $home = $this->get($start);
        $this->assertSame(200, $home->getStatusCode(), $label.' '.$start);
        $this->assertNoRawKeys($home->getContent(), $label.' '.$start);

        $prefix = rtrim($start, '/');
        $paths = collect($this->links($home->getContent()))
            ->push($prefix.'/'.$this->segment('pokladna', $label), $prefix.'/'.$this->segment('kosik', $label))
            ->unique()
            ->take(60);

        $this->assertGreaterThan(5, $paths->count(), $label);

        $this->visited += $paths->count();

        foreach ($paths as $path) {
            $response = $this->get($path);
            $status = $response->getStatusCode();
            $this->assertContains($status, [200, 302], $label.' '.$path.' → '.$status);

            if ($status === 200) {
                $this->assertNoRawKeys($response->getContent(), $label.' '.$path);
            }
        }
    }

    /**
     * Interné odkazy stránky (bez súborov, administrácie a odhlásenia).
     *
     * @return list<string>
     */
    private function links(string $html): array
    {
        preg_match_all('/href="([^"#]*)"/', $html, $matches);
        $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost';

        return collect($matches[1])
            ->map(fn (string $url): string => html_entity_decode($url))
            ->filter(fn (string $url): bool => Str::startsWith($url, ['/', 'http://'.$host, 'https://'.$host]))
            ->map(fn (string $url): string => (parse_url($url, PHP_URL_PATH) ?: '/').(($query = parse_url($url, PHP_URL_QUERY)) ? '?'.$query : ''))
            ->reject(fn (string $path): bool => Str::startsWith($path, ['/admin', '/storage', '/uploads', '/theme-assets', '/theme-screenshot', '/build', '/livewire', '/js', '/css'])
                || preg_match('/\.(css|js|png|jpe?g|webp|svg|ico|xml|txt|pdf|ics)$/', parse_url($path, PHP_URL_PATH) ?: '') === 1)
            ->unique()
            ->values()
            ->all();
    }

    private function segment(string $segment, string $locale): string
    {
        $locale = in_array($locale, self::LOCALES, true) ? $locale : 'en';

        return trans('urls.'.$segment, [], $locale);
    }

    public function test_raw_key_check_finds_untranslated_texts(): void
    {
        $this->assertSame(['shop.cart.title', 'theme::home.hero_title', 'reviews::reviews.form.submit'], $this->rawKeys(
            '<h1>shop.cart.title</h1><p> theme::home.hero_title </p><input placeholder="reviews::reviews.form.submit">'
            .'<script>var x = "shop.cart.title";</script><p>www.example.com</p><a title="Kontakt">info@obchod.sk</a>',
        ));
    }

    private function assertNoRawKeys(string $html, string $where): void
    {
        $this->assertSame([], $this->rawKeys($html), $where);
    }

    /**
     * @return list<string>
     */
    private function rawKeys(string $html): array
    {
        // Len viditeľný text a popisky, nie skripty a štýly.
        $text = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#si', '', $html);
        preg_match_all('/(?:>|(?:alt|title|placeholder|aria-label|content)=")\s*((?:[a-z][a-z_]*::)?(?:shop|theme|messages|validation|admin|urls|[a-z_]+)\.[a-z_]+(?:\.[a-z0-9_]+)*)\s*(?:<|")/', (string) $text, $matches);

        return array_values(array_filter($matches[1], fn (string $key): bool => str_contains($key, '::') || preg_match('/^(shop|theme|messages|validation|urls)\./', $key) === 1));
    }

    private function activate(string $name): void
    {
        $settings = app(GeneralSettings::class);
        $settings->theme = $name;
        $settings->save();

        $themes = app(ThemeManager::class);
        $themes->flush();
        View::replaceNamespace('theme', $themes->viewPaths());
        View::replaceNamespace('reservations', [...$themes->moduleOverridePaths('reservations'), base_path('modules/Reservations/resources/views')]);
        View::getFinder()->flush();
        app('translator')->setLoaded([]);
        $this->app->forgetScopedInstances();
    }
}
