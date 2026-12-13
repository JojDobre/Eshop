<?php

namespace App\Filament\Resources\MenuItems\Pages;

use App\Filament\Concerns\HasSidePanel;
use App\Filament\Resources\MenuItems\MenuItemResource;
use App\Models\MenuItem;
use Filament\Actions\Action;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class ManageMenuItems extends ManageRecords
{
    use HasSidePanel;

    protected static string $resource = MenuItemResource::class;

    /** Na telefóne kratší nadpis „Ponuky“ (F-M-Menu). */
    public function getHeading(): string|Htmlable
    {
        return new HtmlString('<span class="admin-mobile-hidden">'.e(parent::getHeading()).'</span><span class="admin-mobile-only">'.e(__('admin.menus.heading_short')).'</span>');
    }

    /** Na tablete a telefóne krátky podnadpis (F-T-Menu). */
    public function getSubheading(): string|Htmlable|null
    {
        return new HtmlString('<span class="admin-mobile-hidden admin-tablet-hidden">'.e(__('admin.menus.intro')).'</span>'
            .'<span class="admin-desktop-hidden">'.e(__('admin.menus.intro_short')).'</span>');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('preview')->label(__('admin.menus.preview'))->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                ->extraAttributes(['class' => 'admin-mobile-hidden'])
                ->url(url('/'), shouldOpenInNewTab: true),
            $this->panelCreateAction(),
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

    protected function panelName(): string
    {
        return 'menu_item';
    }

    protected function panelDefaults(): array
    {
        return ['location' => $this->activeTab && $this->activeTab !== 'all' ? $this->activeTab : array_key_first(MenuItemResource::locations()), 'type' => 'url'];
    }

    protected function panelCreateData(array $data): array
    {
        return [...$data, 'position' => (int) MenuItem::query()->where('location', $data['location'] ?? '')->max('position') + 1];
    }
}
