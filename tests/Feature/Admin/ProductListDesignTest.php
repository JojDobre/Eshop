<?php

namespace Tests\Feature\Admin;

use Filament\Facades\Filament;
use Livewire\Livewire;
use Modules\Catalog\Filament\Resources\Products\Pages\ListProducts;
use Modules\Catalog\Models\Product;
use Modules\Catalog\ProductDuplicator;
use Tests\Feature\Shop\ShopTestCase;

/**
 * Zoznam produktov podľa finálneho návrhu: záložky, triedenie v lište, duplikovanie, lišta výberu.
 */
class ProductListDesignTest extends ShopTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Háčiky panela (triedenie v lište, lišta výberu) sa registrujú pri spustení panela.
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::bootCurrentPanel();
    }

    public function test_tabs_split_products_by_stock_like_the_design(): void
    {
        $plenty = $this->product('Dosť kusov', stock: 50);
        $unlimited = $this->product('Neobmedzený', stock: 0, attributes: ['track_stock' => false]);
        $low = $this->product('Posledné kusy', stock: 2, attributes: ['low_stock_threshold' => 5]);
        $soldOut = $this->product('Vypredaný', stock: 0);

        $this->actingAs($this->superAdmin());

        Livewire::withQueryParams(['tab' => 'in_stock'])->test(ListProducts::class)
            ->assertCanSeeTableRecords([$plenty, $unlimited])
            ->assertCanNotSeeTableRecords([$low, $soldOut])
            ->assertSee(__('catalog::admin.product.tabs.in_stock'));
    }

    public function test_sort_button_orders_the_list_and_header_sort_overrides_it(): void
    {
        $older = $this->product('Starší');
        $older->forceFill(['created_at' => now()->subDay()])->save();
        $newer = $this->product('Novší');

        $this->actingAs($this->superAdmin());

        $page = Livewire::test(ListProducts::class)
            ->assertSee(__('admin.list.sort.newest'))
            ->assertCanSeeTableRecords([$newer, $older], inOrder: true)
            ->call('setListSort', 'oldest')
            ->assertSet('listSort', 'oldest')
            ->assertCanSeeTableRecords([$older, $newer], inOrder: true)
            // Neznáma možnosť sa ignoruje, predvolená sa do adresy nezapisuje.
            ->call('setListSort', 'unknown')
            ->assertSet('listSort', 'oldest')
            ->call('setListSort', 'newest')
            ->assertSet('listSort', '');

        $this->assertSame('newest', $page->instance()->currentListSort());

        // Kliknutie na hlavičku stĺpca triedenie tlačidla zruší.
        $page->call('sortTable', 'stock_quantity', 'asc');
        $this->assertNull($page->instance()->currentListSort());
    }

    public function test_bulk_actions_are_rendered_in_the_selection_bar(): void
    {
        $this->product('Káva');
        $this->actingAs($this->superAdmin());

        Livewire::test(ListProducts::class)
            ->assertSeeHtml('admin-bulk-bar')
            ->assertSeeHtml('data-admin-bulk')
            ->assertSee(__('catalog::admin.product.bulk_price_short'));
    }

    public function test_duplicate_creates_a_hidden_copy_without_sku_and_stock(): void
    {
        $category = $this->category('Kuchyňa');
        $product = $this->product('Hrnček', price: '9.90', stock: 7, category: $category, attributes: ['sku' => 'HR-1', 'slug' => 'hrncek']);
        $variant = $product->variants()->create(['sku' => 'HR-1-M', 'stock_quantity' => 3]);
        $product->hasMany($product->prices()->getRelated()::class)->create(['product_variant_id' => $variant->id, 'currency' => 'EUR', 'amount' => 1200]);

        $copy = app(ProductDuplicator::class)->duplicate($product);

        $this->assertNotSame($product->id, $copy->id);
        $this->assertSame(__('catalog::admin.product.duplicate_name', ['name' => 'Hrnček']), $copy->name);
        $this->assertNotSame($product->slug, $copy->slug);
        $this->assertNull($copy->sku);
        $this->assertFalse($copy->is_visible);
        $this->assertSame(0, $copy->stock_quantity);
        $this->assertSame([$category->id], $copy->categories()->pluck('categories.id')->all());
        $this->assertSame(990, $copy->fresh()->priceIn('EUR'));

        $copyVariant = $copy->variants()->first();
        $this->assertNull($copyVariant->sku);
        $this->assertSame(0, $copyVariant->stock_quantity);
        $this->assertSame(1200, $copyVariant->prices()->value('amount'));

        // Druhá kópia dostane inú adresu.
        $this->assertNotSame($copy->slug, app(ProductDuplicator::class)->duplicate($product)->slug);
        $this->assertSame(3, Product::query()->count());
    }

    public function test_duplicate_action_redirects_to_the_copy(): void
    {
        $product = $this->product('Taška');
        $this->actingAs($this->superAdmin());

        Livewire::test(ListProducts::class)
            ->callTableAction('duplicate', $product)
            ->assertRedirect();

        $this->assertSame(2, Product::query()->count());
    }
}
