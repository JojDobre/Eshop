<?php

namespace Tests\Feature\Admin;

use App\Core\Support\Price;
use App\Settings\CatalogSettings;
use Livewire\Livewire;
use Modules\Catalog\Filament\Widgets\LowStockProducts;
use Modules\Orders\Filament\Widgets\OrdersOverview;
use Modules\Orders\Filament\Widgets\OrdersToProcess;
use Modules\Orders\Models\Order;
use Tests\Feature\Shop\ShopTestCase;

/**
 * Widgety nástenky: súhrnné karty, objednávky na vybavenie a tovar, ktorý dochádza.
 */
class DashboardWidgetsTest extends ShopTestCase
{
    public function test_orders_to_process_lists_new_orders_with_payment_state(): void
    {
        $this->post(route('cart.add'), ['product_id' => $this->product('Etiópia', '12.90')->id, 'quantity' => 2]);
        $this->post(route('checkout.store'), $this->checkoutData());
        $order = Order::query()->sole();
        $this->actingAs($this->superAdmin());

        $data = Livewire::test(OrdersToProcess::class)->assertOk()->assertSee('#'.$order->number)->instance()->data();

        $this->assertSame(['total' => 1, 'paid' => 0, 'unpaid' => 1], $data['summary']);
        $this->assertSame($order->number, $data['rows'][0]['number']);
        $this->assertSame('JN', $data['rows'][0]['initials']);
        $this->assertFalse($data['rows'][0]['paid']);
        $this->assertSame(Price::format($order->total, $order->currency), $data['rows'][0]['total']);
    }

    public function test_orders_overview_sums_revenue_in_shop_currency(): void
    {
        $this->post(route('cart.add'), ['product_id' => $this->product('Etiópia', '12.90')->id, 'quantity' => 2]);
        $this->post(route('checkout.store'), $this->checkoutData());
        $total = Order::query()->sole()->total;
        $this->actingAs($this->superAdmin());

        $cards = collect(Livewire::test(OrdersOverview::class)
            ->assertOk()
            ->assertSee(__('orders::admin.widget.revenue_today'))
            ->assertSee(__('orders::admin.widget.to_process'))
            ->assertSee(Price::format($total, 'EUR'))
            ->instance()->cards())->keyBy('key');

        $this->assertSame(Price::format($total, 'EUR'), $cards['revenue']['value']);
        $this->assertSame('1', $cards['orders']['value']);
        $this->assertSame('1', $cards['process']['value']);
        $this->assertSame('warning', $cards['process']['tone']);
        $this->assertSame('0', $cards['stock']['value']);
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

        $data = Livewire::test(LowStockProducts::class)->assertOk()->assertSee('Dochádza')->instance()->data();

        // Najmenej kusov navrchu; dosť kusov, skryté a produkty bez sledovania skladu sa nezobrazia.
        $this->assertSame(2, $data['count']);
        $this->assertSame(['Dochádza', 'Vlastný limit'], array_column($data['rows'], 'name'));
        $this->assertSame([2, 8], array_column($data['rows'], 'quantity'));
        $this->assertStringContainsString('tab=low', $data['url']);
    }
}
