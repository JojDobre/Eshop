<?php

namespace Tests\Feature\Shop;

use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Modules\Marketing\Filament\Pages\ManageMarketingSettings;
use Modules\Marketing\MarketingSettings;
use Modules\Orders\CouponType;
use Modules\Orders\Filament\Resources\Coupons\Pages\ManageCoupons;
use Modules\Orders\Models\Coupon;
use Modules\Orders\Models\Order;

class FirstOrderDiscountTest extends ShopTestCase
{
    private function welcomeCoupon(): Coupon
    {
        return Coupon::query()->create(['code' => 'VITAJ10', 'type' => CouponType::Percent, 'value' => 10, 'currency' => 'EUR', 'first_order_only' => true]);
    }

    private function buyWithCoupon(string $email): TestResponse
    {
        $product = $this->product('Vajcia '.uniqid(), '20.00');
        $this->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1]);
        $this->post(route('coupon.apply'), ['code' => 'vitaj10']);

        return $this->post(route('checkout.store'), $this->checkoutData(['email' => $email]));
    }

    public function test_first_order_coupon_works_once_per_email(): void
    {
        $this->welcomeCoupon();

        $this->buyWithCoupon('jana@example.com')->assertSessionHasNoErrors();
        $this->assertSame(200, Order::query()->sole()->discount);

        // Druhý nákup s rovnakým e-mailom (aj s inými veľkými písmenami) kód neprijme.
        $this->buyWithCoupon('JANA@example.com')->assertSessionHasErrors('email');
        $this->assertSame(1, Order::query()->count());

        // Nový zákazník ho použiť môže.
        $this->buyWithCoupon('peter@example.com')->assertSessionHasNoErrors();
        $this->assertSame(2, Order::query()->count());
    }

    public function test_welcome_popup_shows_code_when_enabled(): void
    {
        $this->welcomeCoupon();
        $this->get('/')->assertOk()->assertDontSee('data-welcome-popup', false);

        $settings = app(MarketingSettings::class);
        $settings->welcome_enabled = true;
        $settings->welcome_coupon = 'VITAJ10';
        $settings->welcome_texts = ['sk' => ['title' => 'Zadaj kód pre prvý nákup a získaj 10 % zľavu', 'text' => null]];
        $settings->save();

        $this->get('/')->assertOk()
            ->assertSee('data-welcome-popup', false)
            ->assertSee('VITAJ10')
            ->assertSee('Zadaj kód pre prvý nákup a získaj 10 % zľavu')
            ->assertSee('Zadajte tento kód pri prvom nákupe');

        // Neaktívny kupón okno skryje.
        Coupon::query()->update(['is_active' => false]);
        $this->get('/')->assertOk()->assertDontSee('data-welcome-popup', false);
    }

    public function test_admin_saves_welcome_popup_and_first_order_coupon(): void
    {
        $this->actingAs($this->superAdmin());

        Livewire::test(ManageCoupons::class)
            ->fillForm(['code' => 'PRVY', 'type' => CouponType::Percent->value, 'value' => 10, 'first_order_only' => true], 'panelForm')->call('savePanel')
            ->assertHasNoFormErrors([], 'panelForm');
        $this->assertTrue(Coupon::query()->where('code', 'PRVY')->sole()->first_order_only);

        Livewire::test(ManageMarketingSettings::class)
            ->fillForm(['welcome_enabled' => true, 'welcome_coupon' => 'PRVY', 'welcome_delay' => 5, 'welcome_texts' => ['sk' => ['title' => 'Ahoj', 'text' => 'Zľava 10 %']]])
            ->call('save')
            ->assertHasNoFormErrors();

        $settings = app(MarketingSettings::class);
        $this->assertTrue($settings->welcome_enabled);
        $this->assertSame('PRVY', $settings->welcome_coupon);
        $this->assertSame('Ahoj', $settings->welcome_texts['sk']['title']);
    }
}
