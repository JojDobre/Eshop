<?php

namespace Modules\Catalog\Filament\Resources\Manufacturers\Pages;

use App\Filament\Concerns\HasListSummary;
use App\Filament\Concerns\HasSidePanel;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Database\Eloquent\Model;
use Modules\Catalog\CustomFields\CustomField;
use Modules\Catalog\CustomFields\CustomFieldValues;
use Modules\Catalog\Filament\Resources\Manufacturers\ManufacturerResource;
use Modules\Catalog\Models\Manufacturer;

class ManageManufacturers extends ManageRecords
{
    use HasListSummary;
    use HasSidePanel;

    protected static string $resource = ManufacturerResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->panelCreateAction()];
    }

    protected function summaryKeys(): array
    {
        return ['catalog::admin.manufacturer.summary', 'catalog::admin.manufacturer.hint'];
    }

    /** Výrobcovia s upozornením (mobilný podnadpis „2 potrebujú pozornosť“). */
    protected function attentionCount(): ?int
    {
        return Manufacturer::query()->withCount('products')->get()
            ->filter(fn (Manufacturer $manufacturer) => ManufacturerResource::warnings($manufacturer) !== [])
            ->count();
    }

    /** Nápoveda v lište zoznamu (F-Vyrobcovia). */
    public function reorderHint(): string
    {
        return __('catalog::admin.manufacturer.reorder_hint');
    }

    protected function panelName(): string
    {
        return 'manufacturer';
    }

    protected function panelRecordData(array $data, Model $record): array
    {
        return [...$data, 'custom_fields' => app(CustomFieldValues::class)->get(CustomField::MANUFACTURER, $record->getKey())];
    }

    protected function panelPersist(Model $record, array $data): Model
    {
        return ManufacturerResource::saveWithCustomFields($record, $data);
    }
}
