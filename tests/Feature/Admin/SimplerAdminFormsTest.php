<?php

namespace Tests\Feature\Admin;

use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Modules\Catalog\Filament\Resources\Products\Pages\CreateProduct;
use Modules\Catalog\Filament\Resources\Products\Pages\EditProduct;
use Modules\Catalog\Filament\Resources\Products\Pages\ListProducts;
use Modules\Catalog\Models\Product;
use Modules\Catalog\Models\StockMovement;
use Modules\Pages\Filament\Resources\Pages\Pages\EditPage;
use Modules\Pages\Models\Page;
use Tests\Feature\Shop\ShopTestCase;

/**
 * Zjednodušené formuláre administrácie: záložky produktu, varianty pri vytvorení, rýchla úprava
 * a hromadné akcie v zozname, obsah stránky (text alebo bloky), prirodzené nadpisy.
 */
class SimplerAdminFormsTest extends ShopTestCase
{
    public function test_variants_are_created_together_with_new_product(): void
    {
        $this->actingAs($this->superAdmin());

        Livewire::test(CreateProduct::class)
            ->assertSee(__('admin.new_record.product'))
            ->fillForm([
                'name' => 'Tričko',
                'price' => '19,90',
                'is_visible' => true,
                'variant_options' => [
                    ['name' => 'Veľkosť', 'values' => ['S', 'M', 'L']],
                    ['name' => 'Farba', 'values' => ['Biela', 'Čierna']],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirectContains('tab=variants');

        $product = Product::query()->with('options.values')->sole();
        $this->assertSame(['Veľkosť', 'Farba'], $product->options->pluck('name')->all());
        $this->assertSame(['S', 'M', 'L'], $product->options->first()->values->pluck('value')->all());
        $this->assertSame(6, $product->variants()->count());
        $this->assertSame(1990, $product->priceIn('EUR'));
    }

    public function test_product_without_variant_options_has_no_variants(): void
    {
        $this->actingAs($this->superAdmin());

        Livewire::test(CreateProduct::class)
            ->fillForm(['name' => 'Hrnček', 'price' => '9,90'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(0, Product::query()->sole()->variants()->count());
    }

    public function test_product_form_in_tabs_saves_without_html_form(): void
    {
        $product = $this->product('Káva', '12.90');
        $this->actingAs($this->superAdmin());

        $this->get(EditProduct::getUrl(['record' => $product]))->assertOk()
            ->assertSee(__('catalog::admin.product.tab_variants'))
            ->assertSee(__('catalog::admin.product.tab_prices'));

        Livewire::test(EditProduct::class, ['record' => $product->id])
            ->fillForm(['name' => 'Káva Etiópia', 'price' => '13,50', 'sku' => 'KAVA-1'])
            ->call('save')
            ->assertHasNoFormErrors();

        $product->refresh();
        $this->assertSame('Káva Etiópia', $product->name);
        $this->assertSame('KAVA-1', $product->sku);
        $this->assertSame(1350, $product->priceIn('EUR'));
    }

    public function test_quick_edit_changes_price_and_records_stock_change(): void
    {
        $product = $this->product('Káva', '12.90', stock: 10);
        $this->actingAs($this->superAdmin());

        Livewire::test(ListProducts::class)
            ->callAction(TestAction::make('quickEditPrice')->table($product), data: ['price' => '14,90', 'compare_at_price' => '', 'stock_quantity' => 7])
            ->assertHasNoFormErrors();

        $product->refresh();
        $this->assertSame(1490, $product->priceIn('EUR'));
        $this->assertSame(7, $product->stock_quantity);
        $this->assertSame(-3, StockMovement::query()->where('product_id', $product->id)->latest('id')->value('quantity'));
    }

    public function test_bulk_price_change_by_percent_can_keep_original_price(): void
    {
        $coffee = $this->product('Káva', '10.00');
        $tea = $this->product('Čaj', '20.00');
        $this->actingAs($this->superAdmin());

        Livewire::test(ListProducts::class)
            ->selectTableRecords([$coffee->id, $tea->id])
            ->callAction(TestAction::make('changePrice')->table()->bulk(), data: ['percent' => '-10', 'keep_compare_at' => true])
            ->assertHasNoFormErrors();

        $this->assertSame(900, $coffee->fresh()->priceIn('EUR'));
        $this->assertSame(1800, $tea->fresh()->priceIn('EUR'));
        $this->assertSame(1000, $coffee->fresh()->enteredCompareAtPriceIn('EUR'));
    }

    public function test_bulk_assign_categories_adds_or_replaces(): void
    {
        $coffee = $this->category('Káva');
        $sale = $this->category('Výpredaj');
        $product = $this->product('Etiópia', category: $coffee);
        $this->actingAs($this->superAdmin());

        Livewire::test(ListProducts::class)
            ->selectTableRecords([$product->id])
            ->callAction(TestAction::make('categories')->table()->bulk(), data: ['categories' => [$sale->id], 'replace' => false])
            ->assertHasNoFormErrors();
        $this->assertEqualsCanonicalizing([$coffee->id, $sale->id], $product->categories()->pluck('categories.id')->all());

        Livewire::test(ListProducts::class)
            ->selectTableRecords([$product->id])
            ->callAction(TestAction::make('categories')->table()->bulk(), data: ['categories' => [$sale->id], 'replace' => true])
            ->assertHasNoFormErrors();
        $this->assertSame([$sale->id], $product->categories()->pluck('categories.id')->all());
    }

    public function test_page_with_unfinished_template_shows_warning_and_content_mode(): void
    {
        $this->actingAs($this->superAdmin());
        $template = Page::query()->create(['name' => 'Podmienky', 'slug' => 'podmienky', 'content' => '<p>Predávajúci: [Doplňte.]</p>', 'is_visible' => true]);
        $blocks = Page::query()->create(['name' => 'O nás', 'slug' => 'o-nas', 'content' => '', 'blocks' => [['type' => 'heading', 'data' => ['title' => 'Ahoj']]], 'is_visible' => true]);

        Livewire::test(EditPage::class, ['record' => $template->id])
            ->assertSee(__('pages::admin.placeholders_title'))
            ->assertSet('data.content_mode', 'text');

        Livewire::test(EditPage::class, ['record' => $blocks->id])
            ->assertDontSee(__('pages::admin.placeholders_title'))
            ->assertSet('data.content_mode', 'blocks')
            ->fillForm(['name' => 'O nás 2'])
            ->call('save')
            ->assertHasNoFormErrors();

        // Skrytý editor textu nezmaže bloky ani text.
        $this->assertSame('Ahoj', $blocks->fresh()->blocks[0]['data']['title']);
        $this->assertTrue(Page::containsPlaceholders($template->fresh()->content));
        $this->assertFalse(Page::containsPlaceholders('<p>Hotový text</p>'));
    }
}
