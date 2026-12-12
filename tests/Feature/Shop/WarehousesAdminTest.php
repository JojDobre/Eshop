<?php

namespace Tests\Feature\Shop;

use App\Settings\CatalogSettings;
use Livewire\Livewire;
use Modules\Catalog\Filament\Resources\Warehouses\Pages\ManageWarehouses;
use Modules\Catalog\Models\Warehouse;

class WarehousesAdminTest extends ShopTestCase
{
    private function enableWarehouses(): void
    {
        $settings = app(CatalogSettings::class);
        $settings->feature_warehouses = true;
        $settings->save();
    }

    public function test_warehouse_list_shows_summary_and_warning_for_empty_inactive_warehouse(): void
    {
        $this->enableWarehouses();
        $this->actingAs($this->superAdmin());
        Warehouse::query()->create(['name' => 'Sezónny sklad', 'code' => 'SZ', 'is_active' => false]);

        $this->get('/admin/warehouses')->assertOk()
            ->assertSee('Sezónny sklad')
            ->assertSee(__('catalog::admin.warehouse.empty_inactive_warning'))
            ->assertSee(__('catalog::admin.warehouse.sort_position'));
    }

    public function test_warehouse_can_be_created_in_side_panel(): void
    {
        $this->enableWarehouses();
        $this->actingAs($this->superAdmin());

        Livewire::test(ManageWarehouses::class)
            ->fillForm(['name' => 'Predajňa Kežmarok', 'code' => 'KK', 'address' => 'Hlavné námestie 4', 'is_active' => true], 'panelForm')
            ->call('savePanel')
            ->assertHasNoFormErrors([], 'panelForm');

        $warehouse = Warehouse::query()->where('code', 'KK')->firstOrFail();
        $this->assertSame('Predajňa Kežmarok', $warehouse->name);
        $this->assertSame('Hlavné námestie 4', $warehouse->address);
    }
}
