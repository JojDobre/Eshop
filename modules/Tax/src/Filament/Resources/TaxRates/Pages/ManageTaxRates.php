<?php

namespace Modules\Tax\Filament\Resources\TaxRates\Pages;

use App\Filament\Settings\SettingsLinkAction;
use App\Filament\Settings\SettingsSubNavigation;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Modules\Tax\Filament\Pages\ManageTaxSettings;
use Modules\Tax\Filament\Resources\TaxRates\TaxRateResource;

class ManageTaxRates extends ManageRecords
{
    use SettingsSubNavigation;

    protected static string $resource = TaxRateResource::class;

    protected function getHeaderActions(): array
    {
        return [SettingsLinkAction::make(ManageTaxSettings::class), CreateAction::make()];
    }
}
