<?php

namespace Modules\Catalog\Filament\Resources\CustomFields\Pages;

use App\Filament\Concerns\FillsContentTranslations;
use App\Filament\Concerns\HasListSummary;
use App\Filament\Concerns\HasSidePanel;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Database\Eloquent\Model;
use Modules\Catalog\CatalogFeatures;
use Modules\Catalog\CustomFields\CustomField;
use Modules\Catalog\Filament\Resources\CustomFields\CustomFieldResource;

class ManageCustomFields extends ManageRecords
{
    use HasListSummary;
    use HasSidePanel;

    protected static string $resource = CustomFieldResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->panelCreateAction(),
        ];
    }

    protected function summaryKeys(): array
    {
        return ['catalog::admin.custom_fields.summary', 'catalog::admin.custom_fields.hint'];
    }

    /** Parametre s upozornením (mobilný podnadpis „2 potrebujú pozornosť“). */
    protected function attentionCount(): ?int
    {
        return CustomField::query()
            ->when(! CatalogFeatures::enabled('extra_custom_fields'), fn ($query) => $query->where('entity', CustomField::PRODUCT))
            ->withCount('values')->get()
            ->filter(fn (CustomField $field) => CustomFieldResource::warnings($field) !== [])
            ->count();
    }

    /** Nápoveda v lište zoznamu (F-Parametre). */
    public function reorderHint(): string
    {
        return __('catalog::admin.custom_fields.reorder_hint');
    }

    protected function panelName(): string
    {
        return 'custom_field';
    }

    protected function panelRecordData(array $data, Model $record): array
    {
        return CustomFieldResource::fillOptions(FillsContentTranslations::contentTranslationsForForm($record, $data), $record);
    }

    protected function panelCreateData(array $data): array
    {
        // Polia pre ostatné objekty iba so zapnutou funkciou.
        if (! CatalogFeatures::enabled('extra_custom_fields') || ! in_array($data['entity'] ?? null, CustomField::ENTITIES, true)) {
            $data['entity'] = CustomField::PRODUCT;
        }

        unset($data['editing_locale']);

        return $data;
    }

    /** Uloženie názvov a možností do zvoleného jazyka (ostatné jazyky ostanú). */
    protected function panelPersist(Model $record, array $data): Model
    {
        $locale = $data['editing_locale'] ?? null;
        unset($data['editing_locale']);

        $record->useContentLocale($locale);
        $record->fill($data)->save();
        $record->useContentLocale(null);

        return $record;
    }
}
