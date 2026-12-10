<?php

namespace Modules\Catalog\Filament\Resources\ProductLabels\Pages;

use App\Filament\Concerns\HasListSummary;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Modules\Catalog\Filament\Resources\ProductLabels\ProductLabelResource;

class ManageProductLabels extends ManageRecords
{
    use HasListSummary;

    protected static string $resource = ProductLabelResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }

    protected function summaryKeys(): array
    {
        return ['catalog::admin.product_labels.summary', 'catalog::admin.product_labels.hint'];
    }
}
