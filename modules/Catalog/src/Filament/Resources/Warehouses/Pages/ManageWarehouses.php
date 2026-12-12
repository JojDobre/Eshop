<?php

namespace Modules\Catalog\Filament\Resources\Warehouses\Pages;

use App\Filament\Concerns\HasListSummary;
use App\Filament\Concerns\HasSidePanel;
use Filament\Resources\Pages\ManageRecords;
use Modules\Catalog\Filament\Resources\Warehouses\WarehouseResource;
use Modules\Catalog\Models\Warehouse;

class ManageWarehouses extends ManageRecords
{
    use HasListSummary;
    use HasSidePanel;

    protected static string $resource = WarehouseResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->panelCreateAction()];
    }

    protected function panelName(): string
    {
        return 'warehouse';
    }

    protected function panelCreateData(array $data): array
    {
        return [...$data, 'position' => (int) Warehouse::query()->max('position') + 1];
    }

    protected function summaryKeys(): array
    {
        return ['catalog::admin.warehouse.summary', 'catalog::admin.warehouse.hint'];
    }
}
