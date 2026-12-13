<?php

namespace Tests\Feature\Shop;

use App\Settings\CatalogSettings;
use Livewire\Livewire;
use Modules\Catalog\Filament\Resources\Addons\Pages\ManageAddons;
use Modules\Catalog\Models\Addon;

class AddonsAdminTest extends ShopTestCase
{
    private function enableAddons(): void
    {
        $settings = app(CatalogSettings::class);
        $settings->feature_addons = true;
        $settings->save();
    }

    public function test_addon_list_shows_price_warning_and_active_count(): void
    {
        $this->enableAddons();
        $this->actingAs($this->superAdmin());
        Addon::query()->create(['name' => 'Darčekové balenie', 'price' => 200, 'currency' => 'EUR', 'is_active' => true]);
        Addon::query()->create(['name' => 'Vianočné prianie', 'price' => 150, 'currency' => 'EUR', 'is_active' => false]);

        $this->get('/admin/addons')->assertOk()
            ->assertSee('Darčekové balenie')
            ->assertSee('+2,00')
            ->assertSee(__('catalog::admin.addon.unused_warning'))
            ->assertSee(trans_choice('catalog::admin.addon.summary_active', 1, ['count' => 1]))
            ->assertSee(__('admin.list.reorder_hint'));
    }

    public function test_addon_is_created_in_side_panel_with_decimal_comma(): void
    {
        $this->enableAddons();
        $this->actingAs($this->superAdmin());

        Livewire::test(ManageAddons::class)
            ->fillForm(['name' => 'Gravírovanie', 'price' => '4,50', 'needs_text' => true, 'text_label' => 'Meno', 'text_max_length' => 30], 'panelForm')
            ->call('savePanel')
            ->assertHasNoErrors();

        $addon = Addon::query()->firstOrFail();
        $this->assertSame(450, (int) $addon->price);
        $this->assertSame('Meno', $addon->text_label);
    }
}
