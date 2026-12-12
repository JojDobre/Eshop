<?php

namespace Modules\Catalog\Filament\Resources\ProductTypes\Pages;

use App\Filament\Concerns\HasListSummary;
use App\Filament\Concerns\HasSidePanel;
use Filament\Resources\Pages\ManageRecords;
use Modules\Catalog\Filament\Resources\ProductTypes\ProductTypeResource;

class ManageProductTypes extends ManageRecords
{
    use HasListSummary;
    use HasSidePanel;

    protected static string $resource = ProductTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->panelCreateAction()];
    }

    protected function summaryKeys(): array
    {
        return ['catalog::admin.product_type.summary', 'catalog::admin.product_type.hint'];
    }

    protected function panelName(): string
    {
        return 'product_type';
    }
}
