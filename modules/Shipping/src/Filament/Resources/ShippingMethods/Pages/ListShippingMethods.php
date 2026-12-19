<?php

namespace Modules\Shipping\Filament\Resources\ShippingMethods\Pages;

use App\Filament\Settings\SettingsSubNavigation;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Shipping\Filament\Resources\ShippingMethods\ShippingMethodResource;

class ListShippingMethods extends ListRecords
{
    use SettingsSubNavigation;

    protected static string $resource = ShippingMethodResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
