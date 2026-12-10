<?php

namespace Modules\Customers\Filament\Resources\CustomerGroups\Pages;

use App\Filament\Concerns\HasListSummary;
use App\Models\CustomerGroup;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Modules\Customers\Filament\Resources\CustomerGroups\CustomerGroupResource;

class ManageCustomerGroups extends ManageRecords
{
    use HasListSummary;

    protected static string $resource = CustomerGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->mutateDataUsing(fn (array $data) => [...$data, 'position' => (int) CustomerGroup::query()->max('position') + 1])];
    }

    protected function summaryKeys(): array
    {
        return ['customers::admin.groups.summary', 'customers::admin.groups.hint'];
    }
}
