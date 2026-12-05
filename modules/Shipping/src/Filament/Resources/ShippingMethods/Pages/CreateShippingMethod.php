<?php

namespace Modules\Shipping\Filament\Resources\ShippingMethods\Pages;

use App\Filament\Concerns\HasNewRecordTitle;
use Filament\Resources\Pages\CreateRecord;
use Modules\Shipping\Filament\Resources\ShippingMethods\ShippingMethodResource;

class CreateShippingMethod extends CreateRecord
{
    use HasNewRecordTitle;

    protected static string $resource = ShippingMethodResource::class;
}
