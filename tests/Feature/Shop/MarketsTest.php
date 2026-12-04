<?php

namespace Tests\Feature\Shop;

use App\Core\Content\ShopLocales;
use App\Core\Markets\MarketContext;
use App\Core\Markets\Markets;
use App\Core\Markets\MarketSetup;
use App\Core\Support\Currencies;
use App\Filament\Resources\Markets\Pages\ManageMarkets;
use App\Models\Market;
use App\Settings\CurrencySettings;
use App\Settings\GeneralSettings;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Modules\Cart\Models\CartItem;
use Modules\Catalog\Filament\Resources\Products\Pages\EditProduct;
use Modules\Catalog\Filament\Resources\Products\RelationManagers\MarketPricesRelationManager;

class MarketsTest extends ShopTestCase
{
    private Market $czech;

    private Market $germany;

    protected function setUp(): void
    {
        parent::setUp();

        $settings = app(CurrencySettings::class);
        $settings->rates = ['CZK' => '25'];
        $settings->rounding = ['CZK' => Currencies::ROUND_MATH];
        $settings->save();
        app(Currencies::class)->refresh();

        app(MarketSetup::class)->enable();
        $this->czech = Market::query()->create(['name' => 'Česko', 'url_code' => 'cz', 'locale' => 'cs', 'currency' => 'CZK', 'countries' => ['CZ'], 'position' => 1]);
        $this->germany = Market::query()->create(['name' => 'Deutschland', 'url_code' => 'de', 'locale' => 'en', 'currency' => 'EUR', 'countries' => ['DE', 'AT'], 'price_adjustment' => 20, 'position' => 2]);
    }

    public function test_each_market_has_own_currency_and_prices(): void
    {
        $product = $this->product('Prepeličie vajcia', '10.00');
        $slug = $product->getTranslation('slug', 'sk');

        $this->get('/produkt/'.$slug)->assertOk()->assertSee('10,00')->assertSee('€');
        // Česko: prepočet kurzom do CZK.
        $this->get('/cz/produkt/'.$slug)->assertOk()->assertSee('250')->assertSee('Kč');
        // Nemecko: bežná cena +20 %.
        $this->get('/de/produkt/'.$slug)->assertOk()->assertSee('12.00');
    }

    public function test_market_price_overrides_adjustment(): void
    {
        $product = $this->product('Prepeličie vajcia', '10.00');
        $product->setMarketPrice($this->germany, 1590, 1990);

        $this->get('/de/produkt/'.$product->getTranslation('slug', 'sk'))
            ->assertOk()->assertSee('15.90')->assertSee('19.90')->assertDontSee('12.00');
        // Na ostatných trhoch platí bežná cena.
        $this->get('/produkt/'.$product->getTranslation('slug', 'sk'))->assertOk()->assertSee('10,00')->assertDontSee('15,90');
    }

    public function test_prices_follow_market_context(): void
    {
        $product = $this->product('Vajcia');
        $this->assertSame(1000, $product->basePriceIn('EUR'));

        app(MarketContext::class)->using($this->germany, function () use ($product): void {
            $this->assertSame(1200, $product->fresh()->basePriceIn('EUR'));
            $product->setMarketPrice($this->germany, 1500);
            $this->assertSame(1500, $product->fresh()->basePriceIn('EUR'));
            // V inej mene ako mena trhu platí bežná cena.
            $this->assertSame(25000, $product->fresh()->basePriceIn('CZK'));
        });
    }

    public function test_product_hidden_in_market(): void
    {
        $product = $this->product('Iba doma');
        $product->hiddenMarkets()->attach($this->germany->id);
        $slug = $product->getTranslation('slug', 'sk');

        $this->get('/produkt/'.$slug)->assertOk();
        $this->get('/de/produkt/'.$slug)->assertNotFound();

        $this->post('/de/kosik', ['product_id' => $product->id, 'quantity' => 1]);
        $this->assertSame(0, CartItem::query()->count());
    }

    public function test_links_keep_market_prefix_and_switcher_lists_markets(): void
    {
        $product = $this->product('Prepeličie vajcia');
        $slug = $product->getTranslation('slug', 'sk');

        $response = $this->get('/de/produkt/'.$slug)->assertOk();
        $response->assertSee('href="'.url('/de/kosik').'"', false);
        $response->assertSee('hreflang="en"', false);
        $response->assertSee('hreflang="cs-CZ"', false)->assertSee('hreflang="x-default"', false);
        $response->assertSee('Deutschland')->assertSee('Česko');
    }

    public function test_disabled_markets_restore_previous_behaviour(): void
    {
        app(MarketSetup::class)->disable();
        $product = $this->product('Prepeličie vajcia');

        $this->get('/de/produkt/'.$product->getTranslation('slug', 'sk'))->assertNotFound();
        $this->get('/produkt/'.$product->getTranslation('slug', 'sk'))->assertOk()->assertSee('10,00');
    }

    public function test_admin_manages_markets(): void
    {
        app(MarketSetup::class)->disable();
        $this->actingAs($this->superAdmin());

        Livewire::test(ManageMarkets::class)
            ->assertActionVisible('enable')
            ->callAction('enable')
            ->assertHasNoActionErrors();

        $this->assertTrue(app(GeneralSettings::class)->markets_enabled);

        Livewire::test(ManageMarkets::class)
            ->callAction('create', ['name' => 'Polska', 'url_code' => 'pl', 'locale' => 'en', 'currency' => 'PLN', 'countries' => ['PL']])
            ->assertHasActionErrors(['currency']);

        Livewire::test(ManageMarkets::class)
            ->callAction('create', ['name' => 'Österreich', 'url_code' => 'AT X', 'locale' => 'en', 'currency' => 'EUR'])
            ->assertHasActionErrors(['url_code']);

        Livewire::test(ManageMarkets::class)
            ->callAction('create', ['name' => 'Österreich', 'url_code' => 'at', 'locale' => 'en', 'currency' => 'EUR', 'countries' => ['AT'], 'price_adjustment' => 10])
            ->assertHasNoActionErrors();

        $this->assertDatabaseHas('markets', ['url_code' => 'at', 'currency' => 'EUR']);
        $default = Market::query()->where('is_default', true)->sole();
        Livewire::test(ManageMarkets::class)->assertActionHidden(TestAction::make('delete')->table($default));
    }

    public function test_admin_sets_market_price_and_hides_product(): void
    {
        $product = $this->product('Prepeličie vajcia', '10.00');
        $this->actingAs($this->superAdmin());

        Livewire::test(MarketPricesRelationManager::class, ['ownerRecord' => $product, 'pageClass' => EditProduct::class])
            ->callAction(TestAction::make('create')->table(), ['market_id' => $this->czech->id, 'amount' => '299', 'compare_at_amount' => '349'])
            ->assertHasNoActionErrors();

        $this->assertDatabaseHas('market_prices', ['product_id' => $product->id, 'market_id' => $this->czech->id, 'currency' => 'CZK', 'amount' => 29900, 'compare_at_amount' => 34900]);
        $this->assertDatabaseHas('product_price_history', ['product_id' => $product->id, 'market_id' => $this->czech->id, 'amount' => 29900]);

        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->fillForm(['hiddenMarkets' => [$this->germany->id]])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue($product->fresh()->hiddenMarkets->contains($this->germany));
        $this->get('/cz/produkt/'.$product->getTranslation('slug', 'sk'))->assertOk()->assertSee('299');
    }

    public function test_market_offers_other_languages_and_currencies(): void
    {
        $this->germany->update(['locales' => ['cs'], 'currencies' => ['CZK']]);
        $product = $this->product('Prepeličie vajcia', '10.00');
        $slug = $product->getTranslation('slug', 'sk');

        // Hlavný jazyk trhu bez predpony jazyka, ďalší jazyk s predponou: /de/cz/…
        $main = $this->get('/de/produkt/'.$slug)->assertOk();
        $main->assertSee('<html lang="en"', false)->assertSee('href="'.url('/de/cz/produkt/'.$slug).'"', false);
        $this->get('/de/cz/produkt/'.$slug)->assertOk()->assertSee('<html lang="cs"', false)
            ->assertSee('href="'.url('/de/cz/kosik').'"', false)->assertSee('12,00');

        // Prepnutie meny v rámci trhu: v CZK bez úpravy trhu (cena trhu platí iba v jeho mene).
        $this->post('/de/mena', ['currency' => 'CZK'])->assertRedirect();
        $this->get('/de/produkt/'.$slug)->assertOk()->assertSee('250')->assertSee('Kč');

        // Mena, ktorú trh neponúka, sa nepoužije.
        $this->post('/cz/mena', ['currency' => 'EUR']);
        $this->get('/cz/produkt/'.$slug)->assertOk()->assertSee('Kč');
    }

    public function test_main_market_other_language_has_language_prefix(): void
    {
        Market::query()->where('is_default', true)->update(['locales' => json_encode(['en'])]);
        app(Markets::class)->refresh();
        app(ShopLocales::class)->refresh();
        $product = $this->product('Prepeličie vajcia');
        $slug = $product->getTranslation('slug', 'sk');

        $this->get('/en/produkt/'.$slug)->assertOk()->assertSee('<html lang="en"', false)->assertSee('10.00');
        $this->get('/produkt/'.$slug)->assertOk()->assertSee('<html lang="sk"', false)->assertSee('href="'.url('/en/produkt/'.$slug).'"', false);
    }

    public function test_admin_sets_market_languages_and_currencies(): void
    {
        $this->actingAs($this->superAdmin());

        Livewire::test(ManageMarkets::class)
            ->callAction(TestAction::make('edit')->table($this->germany), ['locales' => ['cs'], 'currencies' => ['CZK']])
            ->assertHasNoActionErrors();

        $this->germany->refresh();
        $this->assertSame(['cs'], $this->germany->locales);
        $this->assertSame(['EUR', 'CZK'], $this->germany->currencyList());
        $this->assertSame(['en', 'cs'], $this->germany->localeList());
    }
}
