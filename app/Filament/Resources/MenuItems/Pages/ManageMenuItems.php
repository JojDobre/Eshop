<?php

namespace App\Filament\Resources\MenuItems\Pages;

use App\Filament\Resources\MenuItems\MenuItemResource;
use App\Models\MenuItem;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ManageMenuItems extends ManageRecords
{
    protected static string $resource = MenuItemResource::class;

    public function getSubheading(): ?string
    {
        return __('admin.menus.intro');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('preview')->label(__('admin.menus.preview'))->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                ->url(url('/'), shouldOpenInNewTab: true),
            CreateAction::make()->label(__('admin.menus.add'))
                ->fillForm(fn () => ['location' => $this->activeTab && $this->activeTab !== 'all' ? $this->activeTab : array_key_first(MenuItemResource::locations()), 'type' => 'url'])
                ->mutateDataUsing(fn (array $data) => [...$data, 'position' => (int) MenuItem::query()->where('location', $data['location'] ?? '')->max('position') + 1]),
        ];
    }

    /** Záložka pre každé miesto ponuky v šablóne (Hlavná ponuka, Ponuka v päte, …). */
    public function getTabs(): array
    {
        return collect(MenuItemResource::locations())
            ->map(fn (string $label, string $key) => Tab::make($label)
                ->badge(MenuItem::query()->where('location', $key)->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('location', $key)))
            ->all();
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return array_key_first(MenuItemResource::locations());
    }
}
