<?php

namespace Tests\Feature\Shop;

use App\Settings\CatalogSettings;
use Livewire\Livewire;
use Modules\Catalog\Filament\Resources\ProductTypes\Pages\ManageProductTypes;
use Modules\Catalog\Models\ProductType;

class ProductTypesAdminTest extends ShopTestCase
{
    private function enableProductTypes(): void
    {
        $settings = app(CatalogSettings::class);
        $settings->feature_product_types = true;
        $settings->save();
    }

    public function test_product_type_list_shows_unused_warning_and_drag_hint(): void
    {
        $this->enableProductTypes();
        $this->actingAs($this->superAdmin());
        ProductType::query()->create(['name' => 'Zviera', 'unit' => 'pcs', 'is_unique' => true, 'requires_shipping' => true]);

        $this->get('/admin/product-types')->assertOk()
            ->assertSee('Zviera')
            ->assertSee(__('catalog::admin.product_type.unused_warning'))
            ->assertSee(__('catalog::admin.product_type.reorder_hint'));
    }

    public function test_product_type_is_created_with_unit_from_segmented_control(): void
    {
        $this->enableProductTypes();
        $this->actingAs($this->superAdmin());

        Livewire::test(ManageProductTypes::class)
            ->fillForm(['name' => 'Potraviny na váhu', 'unit' => 'kg', 'requires_shipping' => true, 'is_unique' => false], 'panelForm')
            ->call('savePanel')
            ->assertHasNoFormErrors([], 'panelForm');

        $type = ProductType::query()->latest('id')->firstOrFail();
        $this->assertSame('kg', $type->unit);
        $this->assertSame('Potraviny na váhu', $type->name);
    }
}
