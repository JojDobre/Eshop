<?php

namespace Modules\Catalog\Filament\Resources\CustomFields\Pages;

use App\Filament\Concerns\HasListSummary;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Modules\Catalog\CatalogFeatures;
use Modules\Catalog\CustomFields\CustomField;
use Modules\Catalog\Filament\Resources\CustomFields\CustomFieldResource;

class ManageCustomFields extends ManageRecords
{
    use HasListSummary;

    protected static string $resource = CustomFieldResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->mutateDataUsing(function (array $data): array {
                // Polia pre ostatné objekty iba so zapnutou funkciou.
                if (! CatalogFeatures::enabled('extra_custom_fields') || ! in_array($data['entity'] ?? null, CustomField::ENTITIES, true)) {
                    $data['entity'] = CustomField::PRODUCT;
                }

                unset($data['editing_locale']);

                return $data;
            }),
        ];
    }

    protected function summaryKeys(): array
    {
        return ['catalog::admin.custom_fields.summary', 'catalog::admin.custom_fields.hint'];
    }
}
