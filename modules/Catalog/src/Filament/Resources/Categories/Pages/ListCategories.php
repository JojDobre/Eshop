<?php

namespace Modules\Catalog\Filament\Resources\Categories\Pages;

use App\Filament\Settings\SettingsLinkAction;
use App\Filament\Tables\ListSettingsMenu;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Modules\Catalog\Filament\Pages\ManageCatalogSettings;
use Modules\Catalog\Filament\Resources\Categories\CategoryResource;
use Modules\Catalog\Models\Category;
use Modules\Transfer\Filament\Pages\DataExport;
use Modules\Transfer\Filament\Pages\DataImportPage;

class ListCategories extends ListRecords
{
    protected static string $resource = CategoryResource::class;

    /** @var list<int>|null ID kategórií s upozornením (počítajú sa raz za požiadavku). */
    private ?array $warningIds = null;

    protected function getHeaderActions(): array
    {
        $t = fn (string $key) => __('catalog::admin.category.'.$key);
        $link = fn (string $name, string $page, string $label, string $icon) => class_exists($page) && SettingsLinkAction::available($page)
            ? [Action::make($name)->label($label)->icon($icon)->url($page::getUrl())]
            : [];

        return [
            // „Nastavenia ⌄“: import a export kategórií, zobrazené stĺpce a nastavenia katalógu (F-Kategorie).
            ListSettingsMenu::make([
                $t('menu_categories') => [
                    ...$link('import', DataImportPage::class, $t('menu_import'), 'heroicon-o-arrow-up-tray'),
                    ...$link('export', DataExport::class, $t('menu_export'), 'heroicon-o-arrow-down-tray'),
                ],
                __('catalog::admin.product.menu_list') => [
                    ListSettingsMenu::columns(),
                    ...$link('catalogSettings', ManageCatalogSettings::class, __('catalog::admin.product.menu_settings'), 'heroicon-o-cog-6-tooth'),
                ],
            ]),
            CreateAction::make()->icon('heroicon-m-plus'),
        ];
    }

    /** Na mobile je počet kategórií nad nadpisom (F-M-Kategorie). */
    public function getPageClasses(): array
    {
        return [...parent::getPageClasses(), 'admin-mhead-top', 'admin-mobile-nofilters'];
    }

    /** „12 kategórií · 4 hlavné · 3 potrebujú pozornosť“; na mobile iba počet. */
    public function getSubheading(): HtmlString
    {
        $total = Category::query()->count();
        $attention = count($this->warningIds());

        return new HtmlString(e(trans_choice('catalog::admin.category.summary', $total, ['count' => $total]))
            .'<span class="admin-mobile-hidden"> · '.e(__('catalog::admin.category.summary_top', ['count' => Category::query()->whereNull('parent_id')->count()])).'</span>'
            .($attention > 0 ? '<span class="admin-mobile-hidden"> · '.e(trans_choice('admin.list.needs_attention', $attention, ['count' => $attention])).'</span>' : ''));
    }

    /** Koniec lišty tabuľky: „Rozbaliť všetko / Zbaliť všetko“ a pravidlá skrytia zbalených podstromov. */
    public function tableToolbarEnd(): View
    {
        return view('catalog::filament.hooks.category-tree');
    }

    /** @return array<string, Tab> */
    public function getTabs(): array
    {
        $t = fn (string $key) => __('catalog::admin.category.tabs.'.$key);
        $empty = fn (Builder $query) => $query->whereDoesntHave('products')->whereDoesntHave('children');
        $warnings = $this->warningIds();

        // Na mobile poradie Všetky, S upozornením, Skryté, Bez produktov (F-M-Kategorie).
        return [
            'all' => Tab::make($t('all'))->badge(Category::query()->count()),
            'visible' => Tab::make($t('visible'))->badge(Category::query()->where('is_visible', true)->count())
                ->extraAttributes(['class' => 'admin-mobile-hidden'])
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_visible', true)),
            'hidden' => Tab::make($t('hidden'))->badge(Category::query()->where('is_visible', false)->count())
                ->extraAttributes(['class' => 'admin-tab-order-2'])
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_visible', false)),
            'empty' => Tab::make($t('empty'))->badge($empty(Category::query())->count())
                ->extraAttributes(['class' => 'admin-tab-order-3'])
                ->modifyQueryUsing($empty),
            'warnings' => Tab::make($t('warnings'))->badge(count($warnings))
                ->extraAttributes(['class' => 'admin-tab-order-1'])
                ->modifyQueryUsing(fn (Builder $query) => $query->whereKey($warnings)),
        ];
    }

    /** @return list<int> */
    private function warningIds(): array
    {
        return $this->warningIds ??= CategoryResource::warningIds();
    }
}
