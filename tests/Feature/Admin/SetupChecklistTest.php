<?php

namespace Tests\Feature\Admin;

use App\Core\Setup\SetupChecklist;
use App\Filament\Widgets\SetupChecklist as SetupChecklistWidget;
use App\Settings\CompanySettings;
use App\Settings\GeneralSettings;
use Livewire\Livewire;
use Modules\Shipping\Models\ShippingMethod;
use Modules\Shipping\ShippingType;
use Tests\Feature\InstalledTestCase;

class SetupChecklistTest extends InstalledTestCase
{
    public function test_dashboard_shows_launch_checklist_evaluated_from_data(): void
    {
        $this->actingAs($this->superAdmin());

        $steps = collect(app(SetupChecklist::class)->steps())->keyBy('key');
        $this->assertSame(['company', 'branding', 'shipping', 'payments', 'terms', 'mail', 'product', 'test_order'], $steps->keys()->all());
        $this->assertFalse($steps['company']['done']);
        $this->assertFalse($steps['terms']['done'], 'Vzorové obchodné podmienky obsahujú zástupné texty.');

        $this->get('/admin')->assertOk()->assertSee('Spustenie obchodu')->assertSee('Vyplňte údaje o firme');

        // Po vyplnení firmy a pridaní dopravy sú kroky hotové bez ručného odkliknutia.
        $company = app(CompanySettings::class);
        $company->company_name = 'Prepeličky s.r.o.';
        $company->street = 'Hlavná 1';
        $company->city = 'Brno';
        $company->zip = '60200';
        $company->save();
        ShippingMethod::query()->create(['name' => 'Kuriér', 'type' => ShippingType::Delivery, 'price' => 99, 'is_active' => true]);

        $steps = collect(app(SetupChecklist::class)->steps())->keyBy('key');
        $this->assertTrue($steps['company']['done']);
        $this->assertTrue($steps['shipping']['done']);
    }

    public function test_checklist_can_be_dismissed(): void
    {
        $this->actingAs($this->superAdmin());

        Livewire::test(SetupChecklistWidget::class)->call('dismiss');

        $this->assertTrue(app(GeneralSettings::class)->setup_checklist_dismissed);
        $this->assertFalse(SetupChecklistWidget::canView());
        $this->get('/admin')->assertOk()->assertDontSee('Spustenie obchodu');
    }
}
