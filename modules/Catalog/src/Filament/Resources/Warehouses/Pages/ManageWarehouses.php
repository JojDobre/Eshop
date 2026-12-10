<?php

namespace Modules\Catalog\Filament\Resources\Warehouses\Pages;

use App\Filament\Concerns\HasListSummary;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Modules\Catalog\Filament\Resources\Warehouses\WarehouseResource;
use Modules\Catalog\Models\Warehouse;

class ManageWarehouses extends ManageRecords
{
    use HasListSummary;

    protected static string $resource = WarehouseResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->mutateDataUsing(fn (array $data) => [...$data, 'position' => (int) Warehouse::query()->max('position') + 1])];
    }

    protected function summaryKeys(): array
    {
        return ['catalog::admin.warehouse.summary', 'catalog::admin.warehouse.hint'];
    }
}
