<?php

namespace Modules\Catalog\Filament\Resources\Categories\Pages;

use App\Filament\Concerns\FillsContentTranslations;
use App\Filament\Concerns\HasHeaderSave;
use App\Filament\Pages\RecordHeading;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Storage;
use Modules\Catalog\CustomFields\CustomField;
use Modules\Catalog\CustomFields\HandlesCustomFields;
use Modules\Catalog\Filament\Resources\Categories\CategoryResource;
use Modules\Catalog\Models\Category;

class EditCategory extends EditRecord
{
    use FillsContentTranslations, HandlesCustomFields, HasHeaderSave;

    protected static string $resource = CategoryResource::class;

    protected function customFieldEntity(): string
    {
        return CustomField::CATEGORY;
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return $this->withCustomFields($this->fillContentTranslations($data), $this->getRecord());
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $this->withoutCustomFields($data);
    }

    protected function afterSave(): void
    {
        $this->saveCustomFields($this->getRecord());
    }

    /** Hlavička: obrázok, názov a pod ním viditeľnosť, nadradená kategória, počet produktov a upozornenia. */
    public function getHeading(): string|Htmlable
    {
        /** @var Category $category */
        $category = $this->getRecord();
        $products = $category->products()->count();
        $warnings = count(CategoryResource::warnings($category));

        return RecordHeading::make($category->name, [
            ['text' => __($category->is_visible ? 'catalog::admin.category.visible' : 'catalog::admin.category.hidden'), 'tone' => $category->is_visible ? 'success' : 'muted'],
            $category->parent ? ['text' => $category->parent->name, 'icon' => 'heroicon-o-folder'] : null,
            trans_choice('admin.list.products_count', $products, ['count' => $products]),
            $warnings > 0 ? ['text' => trans_choice('admin.list.warnings_count', $warnings, ['count' => $warnings]), 'tone' => 'warning', 'icon' => 'heroicon-o-exclamation-triangle'] : null,
        ], $category->image ? Storage::disk('public')->url($category->image) : null);
    }

    protected function getHeaderActions(): array
    {
        /** @var Category $category */
        $category = $this->getRecord();

        return [
            ...$this->localeSwitcherActions(),
            Action::make('view')->label(__('catalog::admin.product.view_in_shop'))->link()
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                ->url(fn () => $category->url(), shouldOpenInNewTab: true)
                ->visible(fn () => $category->is_visible),
            ActionGroup::make([DeleteAction::make()])->color('gray')->button()->hiddenLabel()->icon(Heroicon::OutlinedEllipsisHorizontal),
            $this->headerSaveAction(),
        ];
    }
}
