<?php

namespace Modules\Shipping\Filament\Resources\OwnPickupPoints\Pages;

use App\Filament\Concerns\HasSidePanel;
use App\Filament\Settings\SettingsSubNavigation;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Support\Str;
use Modules\Shipping\Carriers\OwnPointsCarrier;
use Modules\Shipping\Filament\Resources\OwnPickupPoints\OwnPickupPointResource;

class ManageOwnPickupPoints extends ManageRecords
{
    use HasSidePanel;
    use SettingsSubNavigation;

    protected static string $resource = OwnPickupPointResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->panelCreateAction()];
    }

    /** Kód miesta sa vytvorí sám (nemení sa ani pri premenovaní, aby staré objednávky sedeli). */
    protected function panelCreateData(array $data): array
    {
        return [
            ...$data,
            'carrier' => OwnPointsCarrier::KEY,
            'code' => Str::lower(Str::random(10)),
            'type' => 'own',
            'synced_at' => now(),
        ];
    }

    protected function panelName(): string
    {
        return 'own_pickup_point';
    }
}
