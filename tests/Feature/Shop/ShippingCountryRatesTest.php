<?php

namespace Tests\Feature\Shop;

use App\Core\Markets\MarketSetup;
use App\Models\Market;
use Livewire\Livewire;
use Modules\Orders\Models\Order;
use Modules\Shipping\Filament\Resources\ShippingMethods\Pages\EditShippingMethod;

class ShippingCountryRatesTest extends ShopTestCase
{
    public function test_country_rate_overrides_base_price(): void
    {
        $courier = $this->courier();
        $courier->update(['price' => 390, 'free_from' => 5000, 'country_rates' => [
            ['countries' => ['DE', 'AT'], 'currency' => 'EUR', 'price' => 990, 'free_from' => null],
            ['countries' => ['CZ'], 'currency' => 'EUR', 'price' => 490, 'free_from' => 3000],
        ]]);

        $this->assertSame(390, $courier->priceFor(1000, 0, 'EUR', 'SK'));
        $this->assertSame(990, $courier->priceFor(1000, 0, 'EUR', 'DE'));
        // Bez hranice dopravy zadarmo pre Nemecko.
        $this->assertSame(990, $courier->priceFor(9000, 0, 'EUR', 'DE'));
        $this->assertSame(0, $courier->priceFor(3500, 0, 'EUR', 'CZ'));
        $this->assertSame(0, $courier->priceFor(6000, 0, 'EUR', 'SK'));
        $this->assertSame(['DE', 'AT', 'CZ'], $courier->pricedCountries());
    }

    public function test_order_uses_price_for_delivery_country(): void
    {
        $courier = $this->courier();
        $courier->update(['price' => 390, 'free_from' => null, 'countries' => ['SK', 'DE'], 'country_rates' => [
            ['countries' => ['DE'], 'currency' => 'EUR', 'price' => 990, 'free_from' => null],
        ]]);
        $product = $this->product('Vajcia', '10.00');
        $this->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1]);

        $this->post(route('checkout.store'), $this->checkoutData(['billing_country' => 'DE', 'billing_zip' => '10115', 'billing_city' => 'Berlin']))
            ->assertRedirect();

        $order = Order::query()->sole();
        $this->assertSame(990, $order->shipping_price);
        $this->assertSame(1000 + 990 + $order->payment_fee, $order->total);
    }

    public function test_country_restriction_blocks_other_countries(): void
    {
        $this->courier()->update(['countries' => ['SK']]);
        $product = $this->product('Vajcia');
        $this->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1]);

        $this->post(route('checkout.store'), $this->checkoutData(['billing_country' => 'PL']))
            ->assertSessionHasErrors('shipping_method_id');
    }

    public function test_checkout_shows_country_prices_and_market_countries(): void
    {
        app(MarketSetup::class)->enable();
        Market::query()->create(['name' => 'Deutschland', 'url_code' => 'de', 'locale' => 'en', 'currency' => 'EUR', 'countries' => ['DE', 'AT']]);
        $this->courier()->update(['country_rates' => [['countries' => ['AT'], 'currency' => 'EUR', 'price' => 1290, 'free_from' => null]]]);
        $product = $this->product('Vajcia');
        $this->post('/de/kosik', ['product_id' => $product->id, 'quantity' => 1]);

        $response = $this->get('/de/pokladna')->assertOk();
        $response->assertSee('<option value="DE"', false)->assertSee('<option value="AT"', false)->assertDontSee('<option value="SK"', false);
        $response->assertSee('1290');

        // Krajina mimo trhu sa nedá zvoliť.
        $this->post('/de/pokladna', $this->checkoutData(['billing_country' => 'SK']))->assertSessionHasErrors('billing_country');

        $this->post('/de/pokladna', $this->checkoutData(['billing_country' => 'AT', 'billing_zip' => '1010', 'billing_city' => 'Wien']))->assertRedirect();
        $order = Order::query()->sole();
        $this->assertSame(1290, $order->shipping_price);
        $this->assertSame('en', $order->locale);
        $this->assertNotNull($order->market_id);
        $this->assertStringContainsString('/de/objednavka/', $order->publicUrl());
    }

    public function test_admin_saves_country_rates(): void
    {
        $courier = $this->courier();
        $this->actingAs($this->superAdmin());

        Livewire::test(EditShippingMethod::class, ['record' => $courier->getRouteKey()])
            ->fillForm(['countries' => ['SK', 'CZ', 'DE'], 'country_rates' => [
                ['countries' => ['DE'], 'currency' => 'EUR', 'price' => '9,90', 'free_from' => '100'],
            ]])
            ->call('save')
            ->assertHasNoFormErrors();

        $courier->refresh();
        $this->assertSame(['SK', 'CZ', 'DE'], $courier->countries);
        // MySQL ukladá kľúče JSON v inom poradí – porovnanie bez ohľadu na poradie kľúčov.
        $this->assertEquals([['countries' => ['DE'], 'currency' => 'EUR', 'price' => 990, 'free_from' => 10000]], array_values($courier->country_rates));
        $this->assertSame(990, $courier->priceFor(5000, 0, 'EUR', 'DE'));
        $this->assertSame(0, $courier->priceFor(10000, 0, 'EUR', 'DE'));
    }
}
