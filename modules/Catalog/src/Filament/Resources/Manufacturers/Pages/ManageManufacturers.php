<?php

namespace Modules\Catalog\Filament\Resources\Manufacturers\Pages;

use App\Filament\Concerns\HasListSummary;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Modules\Catalog\Filament\Resources\Manufacturers\ManufacturerResource;
use Modules\Catalog\Models\Manufacturer;

class ManageManufacturers extends ManageRecords
{
    use HasListSummary;

    protected static string $resource = ManufacturerResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->using(fn (array $data) => ManufacturerResource::saveWithCustomFields(new Manufacturer, $data))];
    }

    protected function summaryKeys(): array
    {
        return ['catalog::admin.manufacturer.summary', 'catalog::admin.manufacturer.hint'];
    }
}
