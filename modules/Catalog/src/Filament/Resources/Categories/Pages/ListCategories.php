<?php

namespace Modules\Catalog\Filament\Resources\Categories\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Modules\Catalog\Filament\Resources\Categories\CategoryResource;
use Modules\Catalog\Models\Category;

class ListCategories extends ListRecords
{
    protected static string $resource = CategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }

    /** Prehľad: počet kategórií a koľko z nich je hlavných. */
    public function getSubheading(): ?string
    {
        $total = Category::query()->count();

        return collect([
            trans_choice('catalog::admin.category.summary', $total, ['count' => $total]),
            __('catalog::admin.category.summary_top', ['count' => Category::query()->whereNull('parent_id')->count()]),
        ])->implode(' · ');
    }

    /** @return array<string, Tab> */
    public function getTabs(): array
    {
        $t = fn (string $key) => __('catalog::admin.category.tabs.'.$key);
        $empty = fn (Builder $query) => $query->whereDoesntHave('products')->whereDoesntHave('children');

        return [
            'all' => Tab::make($t('all'))->badge(Category::query()->count()),
            'visible' => Tab::make($t('visible'))->badge(Category::query()->where('is_visible', true)->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_visible', true)),
            'hidden' => Tab::make($t('hidden'))->badge(Category::query()->where('is_visible', false)->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_visible', false)),
            'empty' => Tab::make($t('empty'))->badge($empty(Category::query())->count())
                ->modifyQueryUsing($empty),
        ];
    }
}
