<?php

namespace Modules\Catalog\Filament\Resources\StockLots\Pages;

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
use Illuminate\Database\Eloquent\Builder;
use Modules\Catalog\CatalogFeatures;
use Modules\Catalog\Filament\Resources\StockLots\StockLotResource;
use Modules\Catalog\Filament\StockLotTable;
use Modules\Catalog\Models\StockLot;

class ListStockLots extends ListRecords
{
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
            Action::make('openReceive')->label(StockLotTable::t('receive'))->icon(Heroicon::OutlinedInboxArrowDown)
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

    /** Prehľad: kusy na sklade, počet šarží a koľko z nich čoskoro expiruje. */
    public function getSubheading(): ?string
    {
        $inStock = $this->inStock(StockLot::query());
        $pieces = (int) (clone $inStock)->sum('quantity');
        $lots = (clone $inStock)->count();
        $expiring = $this->expiring(StockLot::query())->count();

        return collect([
            trans_choice('catalog::admin.lots.summary', $lots, ['pieces' => number_format($pieces, 0, ',', ' '), 'count' => $lots]),
            CatalogFeatures::enabled('batches') && $expiring > 0
                ? trans_choice('catalog::admin.lots.summary_expiring', $expiring, ['count' => $expiring, 'days' => StockLotTable::warningDays()])
                : null,
        ])->filter()->implode(' · ');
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
