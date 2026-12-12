<?php

namespace Tests\Feature\Admin;

use App\Filament\AdminGroup;
use App\Filament\Pages\Modules;
use App\Filament\Pages\Settings\ManageAdminMenu;
use App\Filament\Pages\Settings\ManageBrandingSettings;
use App\Filament\Pages\Settings\ManageCompanySettings;
use App\Filament\Pages\Settings\ManageGeneralSettings;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use App\Settings\BrandingSettings;
use App\Settings\CompanySettings;
use App\Settings\GeneralSettings;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\Feature\InstalledTestCase;

class AdminPanelTest extends InstalledTestCase
{
    public function test_login_page_is_available(): void
    {
        $this->get('/admin/login')->assertOk();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_super_admin_can_open_all_admin_pages(): void
    {
        $this->actingAs($this->superAdmin());

        foreach (['/admin', '/admin/settings/general', '/admin/settings/branding', '/admin/settings/company', '/admin/users', '/admin/system/modules', '/admin/profile'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_user_without_role_or_inactive_user_cannot_access_admin(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();

        $inactive = $this->superAdmin(['is_active' => false]);
        $this->actingAs($inactive)->get('/admin')->assertForbidden();
    }

    public function test_admin_uses_language_from_user_profile(): void
    {
        $this->actingAs($this->superAdmin(['locale' => 'cs']))
            ->get('/admin/settings/company')
            ->assertSee('Firemní údaje');

        $this->actingAs($this->superAdmin(['locale' => 'en']))
            ->get('/admin/settings/company')
            ->assertSee('Company details');
    }

    public function test_general_settings_can_be_saved(): void
    {
        $this->actingAs($this->superAdmin());

        Livewire::test(ManageGeneralSettings::class)
            ->fillForm([
                'shop_name' => 'Nový názov',
                'tagline' => 'Najlepšia káva v meste',
                'contact_email' => 'kontakt@obchod.sk',
                'default_locale' => 'sk',
                'default_currency' => 'EUR',
                'country' => 'SK',
                'theme' => 'default',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Nový názov', app(GeneralSettings::class)->refresh()->shop_name);
    }

    public function test_invalid_brand_color_is_rejected(): void
    {
        $this->actingAs($this->superAdmin());

        Livewire::test(ManageBrandingSettings::class)
            ->fillForm(['primary_color' => 'red;}</style><script>'])
            ->call('save')
            ->assertHasFormErrors(['primary_color']);

        $this->assertSame('#4f46e5', app(BrandingSettings::class)->refresh()->primary_color);
    }

    public function test_admin_can_create_another_user(): void
    {
        $this->actingAs($this->superAdmin());
        $role = Role::findOrCreate(User::ROLE_SUPER_ADMIN, 'web');

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Eva',
                'email' => 'eva@obchod.sk',
                'password' => 'Heslo12345',
                'locale' => 'sk',
                'roles' => [$role->id],
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertTrue(User::where('email', 'eva@obchod.sk')->firstOrFail()->isSuperAdmin());
    }

    public function test_users_are_created_and_edited_in_side_panel(): void
    {
        $this->actingAs($this->superAdmin());
        $role = Role::findOrCreate(User::ROLE_SUPER_ADMIN, 'web');

        Livewire::test(ListUsers::class)
            ->fillForm(['name' => 'Ivan', 'email' => 'ivan@obchod.sk', 'password' => 'Heslo12345', 'locale' => 'sk', 'roles' => [$role->id], 'is_active' => true], 'panelForm')
            ->call('savePanel')
            ->assertHasNoFormErrors([], 'panelForm');

        $user = User::where('email', 'ivan@obchod.sk')->firstOrFail();
        $this->assertTrue($user->isSuperAdmin());

        Livewire::test(ListUsers::class)
            ->call('editInPanel', (string) $user->id)
            ->assertSchemaStateSet(['name' => 'Ivan', 'roles' => [$role->id]], 'panelForm')
            ->fillForm(['name' => 'Ivan Nový', 'password' => ''], 'panelForm')
            ->call('savePanel')
            ->assertHasNoFormErrors([], 'panelForm');

        $this->assertSame('Ivan Nový', $user->fresh()->name);
        $this->assertTrue(Hash::check('Heslo12345', $user->fresh()->password));
    }

    public function test_admin_cannot_delete_self_or_last_super_admin(): void
    {
        $admin = $this->superAdmin();
        $this->actingAs($admin);

        $this->assertFalse($admin->can('delete', $admin));

        $other = $this->superAdmin();
        $this->assertTrue($admin->can('delete', $other));

        Livewire::test(ListUsers::class)->assertCanSeeTableRecords([$admin, $other]);
    }

    public function test_modules_page_lists_modules(): void
    {
        $this->actingAs($this->superAdmin());

        Livewire::test(Modules::class)
            ->assertOk()
            ->assertSee('Obchod');
    }

    public function test_menu_items_can_be_hidden_and_settings_are_grouped(): void
    {
        $this->actingAs($this->superAdmin());

        Livewire::test(ManageAdminMenu::class)
            ->assertSee(__('catalog::admin.manufacturer.plural'))
            ->set('data.hidden.'.md5(AdminGroup::Catalog->label()), ['manufacturers'])
            ->call('save');

        $this->assertSame(['manufacturers'], app(GeneralSettings::class)->admin_hidden_navigation);
        $menu = $this->get('/admin/settings/general')->assertOk()->getContent();
        $this->assertStringNotContainsString('href="'.url('/admin/manufacturers').'"', $menu);
        // Skrytá stránka je dostupná priamo; jednotlivé nastavenia sú dlaždice na stránke Nastavenia, nie v menu.
        $this->get('/admin/manufacturers')->assertOk();
        // Podmenu nastavení je iba na stránkach nastavení, v hlavnom menu (napr. vo výrobcoch) nie sú.
        $dashboard = $this->get('/admin/manufacturers')->assertOk()->getContent();
        $this->assertStringContainsString('href="'.url('/admin/settings').'"', $dashboard);
        $this->assertStringNotContainsString('href="'.url('/admin/settings/branding').'"', $dashboard);
        $this->assertStringContainsString('href="'.url('/admin/settings/branding').'"', $menu);
    }

    public function test_company_account_is_validated_and_saved_as_iban(): void
    {
        $this->actingAs($this->superAdmin());

        Livewire::test(ManageCompanySettings::class)
            ->fillForm(['country' => 'CZ', 'iban' => 'CZ6508000000192000145398', 'swift' => 'GIBA'])
            ->call('save')
            ->assertHasFormErrors(['iban', 'swift']);

        Livewire::test(ManageCompanySettings::class)
            ->fillForm(['country' => 'CZ', 'iban' => '19-2000145399/0800', 'swift' => 'gibaczpx'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('CZ6508000000192000145399', app(CompanySettings::class)->iban);
        $this->assertSame('GIBACZPX', app(CompanySettings::class)->swift);
    }
}
