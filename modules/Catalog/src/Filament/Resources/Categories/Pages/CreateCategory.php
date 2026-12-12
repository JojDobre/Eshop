<?php

namespace Modules\Catalog\Filament\Resources\Categories\Pages;

use App\Filament\Concerns\HasNewRecordTitle;
use Filament\Resources\Pages\CreateRecord;
use Modules\Catalog\CustomFields\CustomField;
use Modules\Catalog\CustomFields\HandlesCustomFields;
use Modules\Catalog\Filament\Resources\Categories\CategoryResource;
use Modules\Catalog\Models\Category;

class CreateCategory extends CreateRecord
{
    use HandlesCustomFields, HasNewRecordTitle;

    protected static string $resource = CategoryResource::class;

    /** „Pridať podkategóriu“ zo zoznamu: nadradená kategória je predvyplnená (?parent=ID). */
    public function mount(): void
    {
        parent::mount();

        $parent = request()->integer('parent');

        if ($parent > 0 && Category::query()->whereKey($parent)->exists()) {
            $this->data['parent_id'] = $parent;
        }
    }

    protected function customFieldEntity(): string
    {
        return CustomField::CATEGORY;
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $this->withoutCustomFields($data);
    }

    protected function afterCreate(): void
    {
        $this->saveCustomFields($this->getRecord());
    }
}
