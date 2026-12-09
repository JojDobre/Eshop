<?php

namespace Tests\Feature\Shop;

use App\Core\Content\LocalizedSegments;
use App\Core\Content\LocalizedUrls;
use Modules\Cart\Models\CartItem;

/**
 * Preložené adresy obchodu: /en/cart namiesto /en/kosik, predpona jazyka v odkazoch, staré adresy fungujú.
 */
class LocalizedUrlsTest extends ShopTestCase
{
    public function test_translated_paths_open_the_same_pages(): void
    {
        $this->useShopLocales(['en', 'de']);
        $category = $this->category('Káva');
        $this->product('Etiópia', category: $category);

        $this->get('/en/cart')->assertOk()->assertSee('<html lang="en">', false);
        $this->get('/de/warenkorb')->assertOk()->assertSee('<html lang="de">', false);
        $this->get('/en/category/kava')->assertOk()->assertSee('Etiópia');
        $this->get('/en/search?q=Eti')->assertOk()->assertSee('Etiópia');
        $this->get('/en/account/login')->assertOk();
        $this->get('/de/konto/registrieren')->assertOk();

        // Staré slovenské adresy fungujú v každom jazyku (záložky, odkazy v starých e-mailoch).
        $this->get('/en/kosik')->assertOk()->assertSee('<html lang="en">', false);
        $this->get('/en/kategoria/kava')->assertOk();
        // Preložené časti iného jazyka sa nemiešajú.
        $this->get('/de/cart')->assertNotFound();
    }

    public function test_links_use_translated_paths_and_prefix(): void
    {
        $this->useShopLocales(['en']);
        $category = $this->category('Káva');
        $product = $this->product('Etiópia', category: $category);

        $this->get('/en/category/kava')->assertOk()
            ->assertSee('href="'.url('/en/cart').'"', false)
            ->assertSee('href="'.url('/en/product/'.$product->getTranslation('slug', 'sk')).'"', false)
            ->assertSee('<link rel="canonical" href="'.url('/en/category/kava').'">', false)
            ->assertSee('hreflang="sk" href="'.url('/kategoria/kava').'"', false);

        // Predvolený jazyk ostáva bez predpony a so slovenskými adresami.
        $this->get('/kategoria/kava')->assertOk()->assertSee('href="'.url('/kosik').'"', false);
    }

    public function test_canonical_and_pagination_keep_language(): void
    {
        $this->useShopLocales(['en']);
        $category = $this->category('Káva');

        foreach (range(1, 40) as $number) {
            $this->product('Káva '.$number, category: $category);
        }

        $this->get('/en/search?q=Káva')->assertOk()->assertSee('<link rel="canonical" href="'.url('/en/search').'">', false);
        $this->get('/en/category/kava')->assertOk()
            ->assertSee(url('/en/category/kava').'?page=2', false)
            ->assertDontSee(url('/kategoria/kava').'?page=2', false);
    }

    public function test_forms_post_to_translated_paths(): void
    {
        $this->useShopLocales(['en']);
        $product = $this->product('Etiópia');

        $this->post('/en/cart', ['product_id' => $product->id, 'quantity' => 2])->assertRedirect();
        $this->assertSame(2, (int) CartItem::query()->sum('quantity'));

        $this->get('/en/checkout')->assertOk()->assertSee('action="'.url('/en/checkout').'"', false);
    }

    public function test_parameters_are_never_translated(): void
    {
        $this->useShopLocales(['en']);
        $product = $this->product('Košík na ovocie', attributes: ['slug' => 'kosik']);

        $this->assertSame('/en/product/kosik', parse_url(app(LocalizedUrls::class)->in('en', fn () => route('catalog.product', 'kosik')), PHP_URL_PATH));
        $this->get('/en/product/kosik')->assertOk()->assertSee('Košík na ovocie');
        $this->assertSame('/produkt/kosik', app(LocalizedUrls::class)->internalPath('/product/kosik', 'en'));
        // Viac zhodných pevných častí má prednosť (/blog/category/x nie je článok „category“).
        $this->assertSame('/kosik/kupon', app(LocalizedUrls::class)->internalPath('/cart/coupon', 'en'));
        $this->assertSame('/kosik/5', app(LocalizedUrls::class)->internalPath('/cart/5', 'en'));
        $this->assertNull(app(LocalizedUrls::class)->internalPath('/kosik', 'en'));
    }

    public function test_default_language_other_than_slovak_has_translated_paths_without_prefix(): void
    {
        $this->useShopLocales(['sk'], default: 'cs');
        $this->product('Etiópia');

        $this->get('/hledat?q=Eti')->assertOk()->assertSee('<html lang="cs">', false);
        $this->get('/ucet/prihlaseni')->assertOk();
        // Slovenská adresa funguje ďalej, odkazy majú české časti.
        $this->get('/hladat?q=Eti')->assertOk()->assertSee('href="'.url('/kosik').'"', false)
            ->assertSee('<link rel="canonical" href="'.url('/hledat').'">', false);
        // Slovenčina je teraz ďalší jazyk s predponou.
        $this->get('/sk/hladat?q=Eti')->assertOk()->assertSee('<html lang="sk">', false);
    }

    public function test_dictionary_ignores_untranslated_segments(): void
    {
        $segments = app(LocalizedSegments::class);

        $this->assertSame([], $segments->dictionary('sk'));
        $this->assertSame('cart', $segments->dictionary('en')['kosik']);
        $this->assertArrayNotHasKey('newsletter', $segments->dictionary('en'));
        $this->assertSame('/cart/coupon', $segments->localize('kosik/kupon', '/kosik/kupon', 'en'));
        $this->assertSame('/product/kosik', $segments->localize('produkt/{slug}', '/produkt/kosik', 'en'));
    }
}
