<?php

namespace Tests\Feature\Admin;

use Livewire\Livewire;
use Modules\Catalog\Filament\Resources\Products\Pages\ListProducts;
use Modules\Catalog\Models\Product;
use Modules\Orders\Filament\Resources\Orders\Pages\ListOrders;
use Modules\Orders\Models\Order;
use Modules\Orders\OrderStatus;
use Tests\Feature\Shop\ShopTestCase;

/**
 * Zoskupené zoznamy v administrácii: produkty podľa skladu, objednávky podľa stavu.
 */
class ListGroupingTest extends ShopTestCase
{
    public function test_products_are_grouped_by_stock_state(): void
    {
        $soldOut = $this->product('Vypredaný', stock: 0);
        $low = $this->product('Posledné kusy', stock: 4, attributes: ['low_stock_threshold' => 5]);
        $plenty = $this->product('Dosť kusov', stock: 50);
        $unlimited = $this->product('Neobmedzený', stock: 0, attributes: ['track_stock' => false]);
        // Produkt s variantmi: rozhoduje súčet skladu variantov, nie sklad produktu.
        $variants = $this->product('S variantmi', stock: 100);
        $variants->variants()->create(['stock_quantity' => 0]);
        $variants->variants()->create(['stock_quantity' => 0]);

        $this->actingAs($this->superAdmin());

        // Zoskupenie podľa skladu sa zapína tlačidlom „Zoskupiť podľa“.
        $page = Livewire::test(ListProducts::class)
            ->set('tableGrouping', 'stock')
            ->assertSee([__('catalog::admin.product.tabs.sold_out'), __('catalog::admin.product.tabs.low'), __('catalog::admin.product.tabs.in_stock')])
            // Najprv vypredané (najnovšie navrchu), potom dochádzajúce, nakoniec ostatné.
            ->assertCanSeeTableRecords([$variants, $soldOut, $low, $unlimited, $plenty], inOrder: true);

        $group = $page->instance()->getTable()->getGrouping();
        $this->assertSame('stock', $group->getId());

        // Výber záznamov skupiny (hromadné označenie skupiny) počíta databáza rovnako ako zobrazenie.
        $ids = fn (string $key) => $group->scopeQueryByKey(Product::query(), $key)->orderBy('id')->pluck('id')->all();
        $this->assertSame([$soldOut->id, $variants->id], $ids('0'));
        $this->assertSame([$low->id], $ids('1'));
        $this->assertSame([$plenty->id, $unlimited->id], $ids('2'));
    }

    public function test_orders_are_grouped_by_status_in_workflow_order(): void
    {
        $product = $this->product('Káva', stock: 50);
        $shipped = $this->placeOrder($product);
        $cancelled = $this->placeOrder($product);
        $new = $this->placeOrder($product);
        $shipped->update(['status' => OrderStatus::Shipped]);
        $cancelled->update(['status' => OrderStatus::Cancelled]);

        $this->actingAs($this->superAdmin());

        // Záložka Všetky a zoskupenie podľa stavu (predvolene je zoznam bez skupín na záložke Na vybavenie).
        Livewire::withQueryParams(['tab' => 'all'])->test(ListOrders::class)
            ->set('tableGrouping', 'status')
            ->assertSee([OrderStatus::New->getLabel(), OrderStatus::Shipped->getLabel(), OrderStatus::Cancelled->getLabel()])
            ->assertCanSeeTableRecords([$new, $shipped, $cancelled], inOrder: true);
    }

    private function placeOrder(Product $product): Order
    {
        $this->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1]);
        $this->post(route('checkout.store'), $this->checkoutData());

        return Order::query()->latest('id')->firstOrFail();
    }
}
