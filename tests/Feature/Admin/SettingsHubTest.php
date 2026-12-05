<?php

namespace Tests\Feature\Admin;

use App\Filament\Pages\Settings\ManageCompanySettings;
use App\Filament\Pages\Settings\SettingsHub;
use App\Models\User;
use App\Settings\GeneralSettings;
use Livewire\Livewire;
use Modules\Orders\Filament\Resources\Orders\Pages\ListOrders;
use Modules\Shipping\Filament\Resources\ShippingMethods\Pages\EditShippingMethod;
use Modules\Shipping\Models\ShippingMethod;
use Modules\Shipping\ShippingType;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Feature\InstalledTestCase;

class SettingsHubTest extends InstalledTestCase
{
    public function test_settings_hub_groups_all_settings_into_tiles(): void
    {
        $this->actingAs($this->superAdmin());

        $this->get('/admin/settings')->assertOk()
            ->assertSee('Nastavenia')
            ->assertSee('Obchod')->assertSee('Predaj')->assertSee('Prepojenia')
            ->assertSee(ManageCompanySettings::getUrl(), false)
            // Kľúčové slová pre vyhľadávanie (napr. IBAN je vo firemných údajoch).
            ->assertSee('iban', false)
            // Stav: firemné údaje v testovacej inštalácii nie sú vyplnené.
            ->assertSee('chýba adresa firmy');
    }

    public function test_settings_pages_are_not_in_the_menu_but_keep_working(): void
    {
        $this->actingAs($this->superAdmin());
        // Kontrolný zoznam na nástenke odkazuje na firemné údaje – tu sa kontroluje iba menu.
        $general = app(GeneralSettings::class);
        $general->setup_checklist_dismissed = true;
        $general->save();

        $menu = $this->get('/admin')->assertOk();
        $menu->assertSee('/admin/settings"', false);
        $menu->assertDontSee('/admin/settings/company"', false);

        // Stará adresa funguje a vedie späť na prehľad nastavení.
        $this->get('/admin/settings/company')->assertOk()->assertSee(SettingsHub::getUrl(), false);
    }

    public function test_hub_shows_only_tiles_the_user_may_open(): void
    {
        $role = Role::findOrCreate('editor-hub', 'web');
        $role->givePermissionTo(Permission::findOrCreate('users.manage', 'web'));
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole($role);

        $this->actingAs($user)->get('/admin/settings')->assertOk()
            ->assertSee('/admin/users', false)
            ->assertDontSee('/admin/settings/company', false);
    }

    public function test_lists_link_to_their_settings_and_shipping_method_to_its_carrier(): void
    {
        $this->actingAs($this->superAdmin());

        Livewire::test(ListOrders::class)->assertActionVisible('settings');

        $packeta = ShippingMethod::query()->create(['name' => 'Packeta', 'type' => ShippingType::PickupPoint, 'price' => 249, 'carrier' => 'packeta']);
        Livewire::test(EditShippingMethod::class, ['record' => $packeta->getRouteKey()])
            ->assertActionVisible('carrierSettings')
            ->assertSee('/admin/settings/packeta', false);

        $own = ShippingMethod::query()->create(['name' => 'Osobný odber', 'type' => ShippingType::Pickup, 'price' => 0]);
        Livewire::test(EditShippingMethod::class, ['record' => $own->getRouteKey()])->assertActionDoesNotExist('carrierSettings');
    }
}
