<?php

namespace Tests\Feature\Shop;

use Livewire\Livewire;
use Modules\Catalog\Filament\Resources\Manufacturers\Pages\ManageManufacturers;
use Modules\Catalog\Models\Manufacturer;

class ManufacturersAdminTest extends ShopTestCase
{
    public function test_manufacturer_website_without_scheme_is_saved_with_https_and_placed_last(): void
    {
        $this->actingAs($this->superAdmin());
        Manufacturer::query()->create(['name' => 'Bodum']);

        Livewire::test(ManageManufacturers::class)
            ->fillForm(['name' => 'Riess', 'address' => 'Ybbsitz', 'website' => 'riess.at'], 'panelForm')->call('savePanel')
            ->assertHasNoFormErrors([], 'panelForm');

        $riess = Manufacturer::query()->where('name', 'Riess')->firstOrFail();
        $this->assertSame('https://riess.at', $riess->website);
        $this->assertSame(2, $riess->position);

        Livewire::test(ManageManufacturers::class)
            ->fillForm(['name' => 'Zlý web', 'website' => 'nie je web'], 'panelForm')->call('savePanel')
            ->assertHasFormErrors(['website'], 'panelForm');
    }

    public function test_manufacturer_list_shows_warnings_and_drag_hint(): void
    {
        $this->actingAs($this->superAdmin());
        Manufacturer::query()->create(['name' => 'Včelárstvo Hron']);

        $this->get('/admin/manufacturers')->assertOk()
            ->assertSee(__('catalog::admin.manufacturer.no_address'))
            ->assertSee(__('catalog::admin.manufacturer.reorder_hint'));
    }
}
