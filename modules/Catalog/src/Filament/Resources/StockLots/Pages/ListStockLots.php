<?php

namespace Modules\Catalog\Filament\Resources\StockLots\Pages;

use App\Filament\Tables\HasListSort;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Modules\Catalog\CatalogFeatures;
use Modules\Catalog\Filament\Resources\StockLots\StockLotResource;
use Modules\Catalog\Filament\StockLotTable;
use Modules\Catalog\Models\StockLot;

class ListStockLots extends ListRecords
{
    use HasListSort;

    protected static string $resource = StockLotResource::class;

    /** Údaje formulára príjmu tovaru v stálom bočnom paneli. */
    public ?array $receiveData = [];

    /** Na užšej obrazovke je panel príjmu skrytý, kým ho tlačidlo neotvorí. */
    public bool $receiveOpen = false;

    public function mount(): void
    {
        parent::mount();

        $this->receiveForm->fill();
    }

    protected function getHeaderActions(): array
    {
        return [
            // Na telefóne okrúhle tlačidlo „+“ (F-M-Zasoby).
            Action::make('openReceive')->label(StockLotTable::t('receive'))->icon(Heroicon::OutlinedInboxArrowDown)
                ->extraAttributes(['class' => 'admin-mobile-plus'])
                ->action(fn () => $this->receiveOpen = true),
        ];
    }

    public function receiveForm(Schema $schema): Schema
    {
        return $schema->components(StockLotTable::receiveFields())->statePath('receiveData');
    }

    /** Naskladní tovar z panelu a vyprázdni formulár pre ďalší príjem. */
    public function receive(): void
    {
        StockLotTable::receive($this->receiveForm->getState());
        $this->receiveForm->fill();
        $this->receiveOpen = false;
    }

    /** Tabuľka vľavo, stály panel príjmu tovaru vpravo (ako v návrhu). */
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Group::make([
                Group::make([
                    $this->getTabsContentComponent(),
                    RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_BEFORE),
                    EmbeddedTable::make(),
                    RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_AFTER),
                ])->extraAttributes(['class' => 'admin-panel-main']),
                View::make('filament.form-side-panel')->viewData([
                    'form' => 'receiveForm',
                    'submit' => 'receive',
                    'heading' => StockLotTable::t('receive'),
                    'open' => 'receiveOpen',
                ]),
            ])->extraAttributes(['class' => 'admin-panel-layout', 'data-compact-width' => '480']),
        ]);
    }

    /** Triedenie tlačidlom v lište zoznamu; prvé je predvolené (F-Zasoby „Najnovšie“). */
    public static function listSorts(): array
    {
        return [
            'newest' => ['label' => __('admin.list.sort.newest'), 'column' => 'created_at', 'direction' => 'desc'],
            'expiry' => ['label' => StockLotTable::t('sort_expiry'), 'query' => fn (Builder $query) => $query->orderByRaw('expires_at is null')->orderBy('expires_at')],
            'oldest' => ['label' => __('admin.list.sort.oldest'), 'column' => 'created_at', 'direction' => 'asc'],
        ];
    }

    /** @return array<string> */
    public function getPageClasses(): array
    {
        return [...parent::getPageClasses(), 'admin-mhead-top'];
    }

    /** Na telefóne kratší nadpis „Zásoby“ (F-M-Zasoby). */
    public function getHeading(): string|Htmlable
    {
        return new HtmlString('<span class="admin-mobile-hidden">'.e(StockLotResource::getPluralModelLabel()).'</span>'
            .'<span class="admin-mobile-only">'.e(StockLotTable::t('title')).'</span>');
    }

    /**
     * Prehľad: „1 284 ks v 50 šaržiach · 3 končia do 14 dní“; na tablete bez počtu šarží,
     * na telefóne „1 284 ks · 3 šarže končia čoskoro“ (F-Zasoby, F-T-Zasoby, F-M-Zasoby).
     */
    public function getSubheading(): string|Htmlable|null
    {
        $inStock = $this->inStock(StockLot::query());
        $pieces = number_format((int) (clone $inStock)->sum('quantity'), 0, ',', ' ');
        $lots = (clone $inStock)->count();
        $expiring = CatalogFeatures::enabled('batches') ? $this->expiring(StockLot::query())->count() : 0;

        $html = '<span class="admin-tablet-hidden admin-mobile-hidden">'.e(trans_choice('catalog::admin.lots.summary', $lots, ['pieces' => $pieces, 'count' => $lots])).'</span>'
            .'<span class="admin-desktop-hidden">'.e(StockLotTable::t('summary_pieces', ['pieces' => $pieces])).'</span>';

        if ($expiring > 0) {
            $html .= ' · <span class="admin-mobile-hidden">'.e(trans_choice('catalog::admin.lots.summary_expiring', $expiring, ['count' => $expiring, 'days' => StockLotTable::warningDays()])).'</span>'
                .'<span class="admin-mobile-only">'.e(trans_choice('catalog::admin.lots.summary_expiring_mobile', $expiring, ['count' => $expiring])).'</span>';
        }

        return new HtmlString($html);
    }

    /** @return array<string, Tab> */
    public function getTabs(): array
    {
        $t = fn (string $key) => __('catalog::admin.lots.tabs.'.$key);
        $batches = CatalogFeatures::enabled('batches');

        return array_filter([
            'in_stock' => Tab::make($t('in_stock'))->badge($this->inStock(StockLot::query())->count())
                ->modifyQueryUsing(fn (Builder $query) => $this->inStock($query)),
            'expiring' => $batches ? Tab::make($t('expiring'))->badge($this->expiring(StockLot::query())->count())
                ->modifyQueryUsing(fn (Builder $query) => $this->expiring($query)) : null,
            'expired' => $batches ? Tab::make($t('expired'))->badge($this->expired(StockLot::query())->count())
                ->modifyQueryUsing(fn (Builder $query) => $this->expired($query)) : null,
            'all' => Tab::make($t('all'))->badge(StockLot::query()->count()),
        ]);
    }

    private function inStock(Builder $query): Builder
    {
        return $query->where('quantity', '!=', 0);
    }

    /** So zásobou, ešte neexpirované, ale v lehote upozornenia. */
    private function expiring(Builder $query): Builder
    {
        return $this->inStock($query)->whereNotNull('expires_at')
            ->whereDate('expires_at', '>=', today())
            ->whereDate('expires_at', '<=', today()->addDays(StockLotTable::warningDays()));
    }

    private function expired(Builder $query): Builder
    {
        return $this->inStock($query)->whereDate('expires_at', '<', today());
    }
}
