<?php

namespace Modules\Shipping\Filament\Resources\ShippingMethods\Pages;

use App\Filament\Concerns\HasNewRecordTitle;
use App\Filament\Settings\SettingsSubNavigation;
use Filament\Resources\Pages\CreateRecord;
use Modules\Shipping\Filament\Resources\ShippingMethods\ShippingMethodResource;

class CreateShippingMethod extends CreateRecord
{
    use HasNewRecordTitle;
    use SettingsSubNavigation;

    protected static string $resource = ShippingMethodResource::class;
}
