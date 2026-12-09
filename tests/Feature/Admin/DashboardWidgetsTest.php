<?php

namespace Tests\Feature\Admin;

use App\Core\Support\Price;
use App\Filament\Widgets\QuickActions;
use App\Settings\CatalogSettings;
use Livewire\Livewire;
use Modules\Catalog\Filament\Widgets\LowStockProducts;
use Modules\Orders\Filament\Widgets\OrdersOverview;
use Modules\Orders\Models\Order;
use Tests\Feature\Shop\ShopTestCase;

/**
 * Widgety nástenky: rýchle akcie s počtami, prehľad objednávok a tovar, ktorý dochádza.
 */
class DashboardWidgetsTest extends ShopTestCase
{
    public function test_quick_actions_show_counts_of_new_orders(): void
    {
        $this->post(route('cart.add'), ['product_id' => $this->product('Etiópia', '12.90')->id, 'quantity' => 2]);
        $this->post(route('checkout.store'), $this->checkoutData());
        $this->actingAs($this->superAdmin());

        $tiles = collect(Livewire::test(QuickActions::class)->assertOk()->instance()->tiles())->keyBy('label');

        $this->assertSame(1, $tiles[__('admin.quick.orders')]['count']);
        $this->assertTrue($tiles[__('admin.quick.new_product')]['accent']);
        $this->assertStringContainsString('/admin/products/create', $tiles[__('admin.quick.new_product')]['url']);
        $this->assertArrayHasKey(__('admin.quick.design'), $tiles->all());
    }

    public function test_orders_overview_sums_revenue_in_shop_currency(): void
    {
        $this->post(route('cart.add'), ['product_id' => $this->product('Etiópia', '12.90')->id, 'quantity' => 2]);
        $this->post(route('checkout.store'), $this->checkoutData());
        $total = Order::query()->sole()->total;
        $this->actingAs($this->superAdmin());

        Livewire::test(OrdersOverview::class)
            ->assertOk()
            ->assertSee(__('orders::admin.widget.new_orders'))
            ->assertSee(__('orders::admin.widget.revenue_today'))
            ->assertSee(trans_choice('orders::admin.widget.orders_30_days', 1, ['count' => 1]))
            ->assertSee(Price::format($total, 'EUR'));
    }

    public function test_low_stock_widget_lists_only_tracked_visible_products_under_threshold(): void
    {
        app(CatalogSettings::class)->fill(['low_stock_threshold' => 3])->save();
        $low = $this->product('Dochádza', '5.00', 2);
        $custom = $this->product('Vlastný limit', '5.00', 8, attributes: ['low_stock_threshold' => 10]);
        $plenty = $this->product('Dosť', '5.00', 20);
        $hidden = $this->product('Skrytý', '5.00', 0, attributes: ['is_visible' => false]);
        $untracked = $this->product('Bez skladu', '5.00', 0, attributes: ['track_stock' => false]);
        $this->actingAs($this->superAdmin());

        Livewire::test(LowStockProducts::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$low, $custom], inOrder: true)
            ->assertCanNotSeeTableRecords([$plenty, $hidden, $untracked]);
    }
}
