<?php

namespace Modules\Shipping\Filament\Resources\ShippingMethods\Pages;

use App\Filament\Concerns\FillsContentTranslations;
use App\Filament\Settings\SettingsLinkAction;
use App\Filament\Settings\SettingsSubNavigation;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Shipping\Filament\Pages\CarrierSettingsPage;
use Modules\Shipping\Filament\Resources\ShippingMethods\ShippingMethodResource;

class EditShippingMethod extends EditRecord
{
    use FillsContentTranslations;
    use SettingsSubNavigation;

    protected static string $resource = ShippingMethodResource::class;

    protected function getHeaderActions(): array
    {
        // Spôsob dopravy cez kuriéra: nastavenie jeho prepojenia je o jedno kliknutie ďalej.
        $carrierPage = CarrierSettingsPage::forCarrier($this->getRecord()->carrier);
        $carrierActions = $carrierPage === null ? [] : [
            SettingsLinkAction::make($carrierPage, __('shipping::admin.carriers.settings_link', ['carrier' => $carrierPage::getNavigationLabel()]))->name('carrierSettings'),
        ];

        return [...$carrierActions, ...$this->localeSwitcherActions(), DeleteAction::make()];
    }
}
