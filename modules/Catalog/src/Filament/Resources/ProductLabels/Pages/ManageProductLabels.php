<?php

namespace Modules\Catalog\Filament\Resources\ProductLabels\Pages;

use App\Filament\Concerns\HasListSummary;
use App\Filament\Concerns\HasSidePanel;
use Filament\Resources\Pages\ManageRecords;
use Modules\Catalog\Filament\Resources\ProductLabels\ProductLabelResource;
use Modules\Catalog\Models\ProductLabel;

class ManageProductLabels extends ManageRecords
{
    use HasListSummary;
    use HasSidePanel;

    protected static string $resource = ProductLabelResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->panelCreateAction()];
    }

    protected function summaryKeys(): array
    {
        return ['catalog::admin.product_labels.summary', 'catalog::admin.product_labels.hint'];
    }

    /** Štítky s upozornením (mobilný podnadpis „2 potrebujú pozornosť“). */
    protected function attentionCount(): ?int
    {
        return ProductLabel::query()->withCount('products')->get()
            ->filter(fn (ProductLabel $label) => ProductLabelResource::warnings($label) !== [])
            ->count();
    }

    protected function panelName(): string
    {
        return 'product_label';
    }
}
