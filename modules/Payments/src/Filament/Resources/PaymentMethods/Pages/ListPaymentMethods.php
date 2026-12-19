<?php

namespace Modules\Payments\Filament\Resources\PaymentMethods\Pages;

use App\Filament\Settings\SettingsSubNavigation;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Payments\Filament\Resources\PaymentMethods\PaymentMethodResource;

class ListPaymentMethods extends ListRecords
{
    use SettingsSubNavigation;

    protected static string $resource = PaymentMethodResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
