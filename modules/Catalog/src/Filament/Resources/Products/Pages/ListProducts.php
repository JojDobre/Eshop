<?php

namespace Modules\Catalog\Filament\Resources\Products\Pages;

use App\Filament\Settings\SettingsLinkAction;
use App\Filament\Tables\HasListSort;
use App\Filament\Tables\ListSettingsMenu;
use App\Settings\CatalogSettings;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Modules\Catalog\Filament\Pages\ManageCatalogSettings;
use Modules\Catalog\Filament\Resources\Products\ProductResource;
use Modules\Catalog\Models\Category;
use Modules\Catalog\Models\Product;
use Modules\Catalog\ProductWarnings;
use Modules\Transfer\Filament\Pages\DataExport;
use Modules\Transfer\Filament\Pages\DataImportPage;
use Throwable;

class ListProducts extends ListRecords
{
    use HasListSort;

    protected static string $resource = ProductResource::class;

    /** @var array<string, int>|null Počty produktov v záložkách (počítajú sa raz za požiadavku). */
    private ?array $counts = null;

    protected function getHeaderActions(): array
    {
        $t = fn (string $key) => __('catalog::admin.product.'.$key);
        $link = fn (string $name, string $page, string $label, string $icon) => SettingsLinkAction::available($page)
            ? [Action::make($name)->label($label)->icon($icon)->url($page::getUrl())]
            : [];

        return [
            // „Nastavenia ⌄“: import a export produktov, zobrazené stĺpce a nastavenia katalógu.
            ListSettingsMenu::make([
                $t('menu_products') => [
                    ...$link('import', DataImportPage::class, $t('menu_import'), 'heroicon-o-arrow-up-tray'),
                    ...$link('export', DataExport::class, $t('menu_export'), 'heroicon-o-arrow-down-tray'),
                ],
                $t('menu_list') => [
                    ListSettingsMenu::columns(),
                    ...$link('catalogSettings', ManageCatalogSettings::class, $t('menu_settings'), 'heroicon-o-cog-6-tooth'),
                ],
            ]),
            CreateAction::make()->icon('heroicon-m-plus'),
        ];
    }

    /** Na mobile je počet produktov nad nadpisom (hlavné stránky spodnej lišty, ako v návrhu). */
    public function getPageClasses(): array
    {
        return [...parent::getPageClasses(), 'admin-mhead-top', 'admin-mobile-nofilters'];
    }

    /** Triedenie tlačidlom v lište zoznamu; prvé je predvolené. */
    public static function listSorts(): array
    {
        $t = fn (string $key) => __('catalog::admin.product.'.$key);

        return [
            'newest' => ['label' => __('admin.list.sort.newest'), 'column' => 'created_at', 'direction' => 'desc'],
            'oldest' => ['label' => __('admin.list.sort.oldest'), 'column' => 'created_at', 'direction' => 'asc'],
            'name' => ['label' => __('admin.list.sort.name'), 'query' => fn (Builder $query) => $query->orderBy('name->'.app(Product::class)->getLocale())],
            'stock' => ['label' => $t('sort_stock'), 'query' => fn (Builder $query) => $query->orderByRaw('track_stock desc')->orderBy('stock_quantity')],
        ];
    }

    /**
     * Prehľad pod nadpisom ako v návrhu: „48 produktov v 6 kategóriách · 2 vypredané · 6 s upozornením“.
     * Na mobile iba počet produktov.
     */
    public function getSubheading(): HtmlString
    {
        $counts = $this->counts();
        $categories = Category::query()->count();

        $part = fn (string $class, string $text) => '<span class="'.$class.'">'.e($text).'</span>';

        // Na tablete „48 produktov · 6 s upozornením“, na mobile iba počet produktov.
        return new HtmlString(
            e(trans_choice('catalog::admin.product.summary_total', $counts['all'], ['count' => $counts['all']]))
            .($categories > 0 ? $part('admin-desktop-only', ' '.trans_choice('catalog::admin.product.summary_categories', $categories, ['count' => $categories])) : '')
            .($counts['sold_out'] > 0 ? $part('admin-desktop-only', ' · '.__('catalog::admin.product.summary_sold_out', ['count' => $counts['sold_out']])) : '')
            .($counts['warnings'] > 0 ? $part('admin-mobile-hidden', ' · '.__('catalog::admin.product.summary_warnings', ['count' => $counts['warnings']])) : '')
        );
    }

    /**
     * Záložky nad tabuľkou ako v návrhu: všetky, na sklade, málo, vypredané, skryté, s upozornením – s počtami.
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $t = fn (string $key) => __('catalog::admin.product.tabs.'.$key);
        $counts = $this->counts();

        return [
            'all' => Tab::make($t('all'))->badge($counts['all']),
            // Na mobile návrh ukazuje iba Všetky, S upozornením, Málo a Skryté; na tablete chýba S upozornením.
            'in_stock' => Tab::make($t('in_stock'))->badge($counts['in_stock'])->extraAttributes(['class' => 'admin-mobile-hidden'])
                ->modifyQueryUsing(fn (Builder $query) => self::inStock($query)),
            'low' => Tab::make($t('low'))->badge($counts['low'])->extraAttributes(['class' => 'admin-tab-order-2'])
                ->modifyQueryUsing(fn (Builder $query) => self::lowStock($query)),
            'sold_out' => Tab::make($t('sold_out'))->badge($counts['sold_out'])->extraAttributes(['class' => 'admin-mobile-hidden'])
                ->modifyQueryUsing(fn (Builder $query) => self::soldOut($query)),
            'hidden' => Tab::make($t('hidden'))->badge($counts['hidden'])
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_visible', false)),
            'warnings' => Tab::make($t('warnings'))->badge($counts['warnings'])->extraAttributes(['class' => 'admin-tablet-hidden admin-tab-order-1'])
                ->modifyQueryUsing(fn (Builder $query) => app(ProductWarnings::class)->scope($query)),
        ];
    }

    /** @return array<string, int> */
    private function counts(): array
    {
        return $this->counts ??= [
            'all' => Product::query()->count(),
            'in_stock' => self::inStock(Product::query())->count(),
            'low' => self::lowStock(Product::query())->count(),
            'sold_out' => self::soldOut(Product::query())->count(),
            'hidden' => Product::query()->where('is_visible', false)->count(),
            'warnings' => app(ProductWarnings::class)->scope(Product::query())->count(),
        ];
    }

    /** Sledovaný sklad, ešte nie vypredaný, ale na hranici upozornenia (vlastnej alebo z nastavení katalógu). */
    private static function lowStock(Builder $query): Builder
    {
        try {
            $default = app(CatalogSettings::class)->low_stock_threshold;
        } catch (Throwable) {
            $default = 3;
        }

        return $query->where('track_stock', true)->where('stock_quantity', '>', 0)
            ->whereRaw('stock_quantity <= COALESCE(low_stock_threshold, ?)', [$default]);
    }

    /** Na sklade: neobmedzený sklad alebo zásoba nad hranicou upozornenia (nie „málo“ ani „vypredané“). */
    private static function inStock(Builder $query): Builder
    {
        return $query->where(fn (Builder $query) => $query->where('track_stock', false)
            ->orWhereNotIn('id', self::lowStock(Product::query())->select('id'))
            ->whereNotIn('id', self::soldOut(Product::query())->select('id')));
    }

    private static function soldOut(Builder $query): Builder
    {
        return $query->where('track_stock', true)->where('stock_quantity', '<=', 0);
    }
}
