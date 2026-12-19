<?php

namespace Modules\Shipping\Filament\Resources\ShippingMethods\Pages;

use App\Filament\Settings\SettingsSubNavigation;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;
use Modules\Shipping\Filament\Resources\ShippingMethods\ShippingMethodResource;
use Modules\Shipping\Models\ShippingMethod;

class ListShippingMethods extends ListRecords
{
    use SettingsSubNavigation;

    protected static string $resource = ShippingMethodResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }

    /** Podnadpis: počet spôsobov a ako zmeniť poradie. */
    public function getSubheading(): string|Htmlable|null
    {
        $count = ShippingMethod::query()->count();

        return trans_choice('shipping::admin.summary', $count, ['count' => $count]);
    }
}
