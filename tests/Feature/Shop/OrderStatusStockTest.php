<?php

namespace Tests\Feature\Shop;

use Illuminate\Support\Facades\Event;
use Modules\Catalog\Models\StockMovement;
use Modules\Orders\Actions\ChangeOrderStatus;
use Modules\Orders\CheckoutException;
use Modules\Orders\Events\OrderStatusChanged;
use Modules\Orders\Models\Order;
use Modules\Orders\Models\OrderHistoryEntry;
use Modules\Orders\OrderStatus;

/**
 * Storno a obnovenie objednávky: tovar sa vracia na sklad a znova odpisuje, aj pri starších
 * objednávkach, ktoré si ešte nepamätajú, odkiaľ sa tovar vydal.
 */
class OrderStatusStockTest extends ShopTestCase
{
    private function order(int $quantity = 2): Order
    {
        $this->post(route('cart.add'), ['product_id' => $this->product('Etiópia', '12.90', 5)->id, 'quantity' => $quantity]);
        $this->post(route('checkout.store'), $this->checkoutData());

        return Order::query()->latest('id')->firstOrFail();
    }

    /** Objednávka spred evidencie výdaja (bez „allocations“). */
    private function legacyOrder(int $quantity = 2): Order
    {
        $order = $this->order($quantity);
        $order->items()->update(['allocations' => null]);

        return $order->fresh('items');
    }

    public function test_cancel_and_restore_of_legacy_order_moves_stock_and_logs_history(): void
    {
        Event::fake([OrderStatusChanged::class]);
        $order = $this->legacyOrder();
        $product = $order->items->first()->product;
        $this->assertSame(3, $product->fresh()->stock_quantity);
        $admin = $this->superAdmin();

        app(ChangeOrderStatus::class)->handle($order, OrderStatus::Cancelled, $admin, notifyCustomer: false);
        $this->assertSame(5, $product->fresh()->stock_quantity);
        $this->assertTrue(StockMovement::query()->where('type', StockMovement::CANCEL)->where('reference', $order->number)->exists());

        app(ChangeOrderStatus::class)->handle($order->fresh(), OrderStatus::Processing, $admin);
        $this->assertSame(3, $product->fresh()->stock_quantity);
        $this->assertTrue(StockMovement::query()->where('type', StockMovement::RESTORE)->exists());

        $history = $order->history()->where('type', OrderHistoryEntry::STATUS)->latest('id')->first();
        $this->assertEquals(['from' => 'cancelled', 'to' => 'processing'], $history->data);
        $this->assertSame($admin->id, $history->user_id);
        Event::assertDispatched(OrderStatusChanged::class, fn (OrderStatusChanged $event): bool => $event->to === OrderStatus::Cancelled && ! $event->notifyCustomer);
        Event::assertDispatchedTimes(OrderStatusChanged::class, 2);
    }

    public function test_same_status_does_nothing(): void
    {
        Event::fake([OrderStatusChanged::class]);
        $order = $this->order();

        app(ChangeOrderStatus::class)->handle($order, $order->status);

        Event::assertNotDispatched(OrderStatusChanged::class);
        $this->assertSame(0, $order->history()->where('type', OrderHistoryEntry::STATUS)->count());
    }

    public function test_restore_is_refused_when_stock_was_sold_meanwhile(): void
    {
        foreach ([$this->legacyOrder(), $this->order()] as $order) {
            app(ChangeOrderStatus::class)->handle($order, OrderStatus::Cancelled);
            $order->items->first()->product->update(['stock_quantity' => 1]);

            try {
                app(ChangeOrderStatus::class)->handle($order->fresh(), OrderStatus::Processing);
                $this->fail('Obnovenie malo byť odmietnuté.');
            } catch (CheckoutException $e) {
                $this->assertSame(__('orders::messages.not_enough_stock_to_restore', ['product' => 'Etiópia']), $e->getMessage());
            }

            $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        }
    }

    public function test_untracked_and_deleted_products_are_skipped(): void
    {
        $order = $this->legacyOrder();
        $product = $order->items->first()->product;
        $product->update(['track_stock' => false]);

        app(ChangeOrderStatus::class)->handle($order, OrderStatus::Cancelled);
        $this->assertSame(3, $product->fresh()->stock_quantity);

        $order->items()->update(['product_id' => null]);
        app(ChangeOrderStatus::class)->handle($order->fresh('items'), OrderStatus::Processing);
        $this->assertSame(OrderStatus::Processing, $order->fresh()->status);
    }
}
