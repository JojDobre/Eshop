<?php

namespace Modules\Catalog\Filament\Resources\AvailabilityStatuses\Pages;

use App\Filament\Concerns\HasListSummary;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Modules\Catalog\Filament\Resources\AvailabilityStatuses\AvailabilityStatusResource;

class ManageAvailabilityStatuses extends ManageRecords
{
    use HasListSummary;

    protected static string $resource = AvailabilityStatusResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }

    protected function summaryKeys(): array
    {
        return ['catalog::admin.availability.summary', 'catalog::admin.availability.hint'];
    }
}
