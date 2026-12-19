<?php

namespace Modules\Payments\Filament\Resources\PaymentMethods\Pages;

use App\Filament\Concerns\HasNewRecordTitle;
use App\Filament\Settings\SettingsSubNavigation;
use Filament\Resources\Pages\CreateRecord;
use Modules\Payments\Filament\Resources\PaymentMethods\PaymentMethodResource;

class CreatePaymentMethod extends CreateRecord
{
    use HasNewRecordTitle;
    use SettingsSubNavigation;

    protected static string $resource = PaymentMethodResource::class;
}
