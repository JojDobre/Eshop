<?php

namespace Modules\Catalog\Filament\Resources\ProductTypes\Pages;

use App\Filament\Concerns\HasListSummary;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Modules\Catalog\Filament\Resources\ProductTypes\ProductTypeResource;

class ManageProductTypes extends ManageRecords
{
    use HasListSummary;

    protected static string $resource = ProductTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }

    protected function summaryKeys(): array
    {
        return ['catalog::admin.product_type.summary', 'catalog::admin.product_type.hint'];
    }
}
