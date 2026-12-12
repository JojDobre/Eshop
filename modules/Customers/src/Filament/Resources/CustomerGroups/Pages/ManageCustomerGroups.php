<?php

namespace Modules\Customers\Filament\Resources\CustomerGroups\Pages;

use App\Filament\Concerns\HasListSummary;
use App\Filament\Concerns\HasSidePanel;
use App\Models\CustomerGroup;
use Filament\Resources\Pages\ManageRecords;
use Modules\Customers\Filament\Resources\CustomerGroups\CustomerGroupResource;

class ManageCustomerGroups extends ManageRecords
{
    use HasListSummary;
    use HasSidePanel;

    protected static string $resource = CustomerGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->panelCreateAction()];
    }

    protected function summaryKeys(): array
    {
        return ['customers::admin.groups.summary', 'customers::admin.groups.hint'];
    }

    protected function panelName(): string
    {
        return 'customer_group';
    }

    protected function panelCreateData(array $data): array
    {
        return [...$data, 'position' => (int) CustomerGroup::query()->max('position') + 1];
    }
}
