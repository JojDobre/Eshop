<?php

namespace Modules\Catalog\Filament\Resources\Warehouses\Pages;

use App\Filament\Concerns\HasListSummary;
use App\Filament\Concerns\HasSidePanel;
use App\Filament\Tables\HasListSort;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Modules\Catalog\Filament\Resources\Warehouses\WarehouseResource;
use Modules\Catalog\Models\Warehouse;

class ManageWarehouses extends ManageRecords
{
    use HasListSort;
    use HasListSummary;
    use HasSidePanel;

    protected static string $resource = WarehouseResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->panelCreateAction()];
    }

    protected function panelName(): string
    {
        return 'warehouse';
    }

    protected function panelCreateData(array $data): array
    {
        return [...$data, 'position' => (int) Warehouse::query()->max('position') + 1];
    }

    protected function summaryKeys(): array
    {
        return ['catalog::admin.warehouse.summary', 'catalog::admin.warehouse.hint'];
    }

    /**
     * Triedenie tlačidlom v lište (F-Sklady „Najnovšie“); poradie výdaja sa mení potiahnutím v režime radenia.
     *
     * @return array<string, array{label: string, column?: string, direction?: string}>
     */
    public static function listSorts(): array
    {
        return [
            'newest' => ['label' => __('admin.list.sort.newest'), 'column' => 'created_at', 'direction' => 'desc'],
            'oldest' => ['label' => __('admin.list.sort.oldest'), 'column' => 'created_at', 'direction' => 'asc'],
            'name' => ['label' => __('admin.list.sort.name'), 'column' => 'name'],
            'position' => ['label' => __('catalog::admin.warehouse.sort_position'), 'column' => 'position'],
        ];
    }

    /** Položka v ponuke triedenia, ktorá zapne presúvanie skladov (poradie výdaja). */
    public function reorderLabel(): string
    {
        return __($this->isTableReordering() ? 'catalog::admin.warehouse.reorder_done' : 'catalog::admin.warehouse.reorder');
    }

    /** Podnadpis „3 sklady · 1 284 ks na sklade“ (na mobile bez „na sklade“, nad nadpisom). */
    public function getSubheading(): string|Htmlable|null
    {
        $count = Warehouse::query()->count();
        $pieces = (int) Warehouse::query()->withSum('lots', 'quantity')->get()->sum('lots_sum_quantity');

        return new HtmlString(e(trans_choice('catalog::admin.warehouse.summary', $count, ['count' => $count])).' · '
            .e(WarehouseResource::formatPieces($pieces)).' '.e(__('catalog::admin.warehouse.pieces_short'))
            .'<span class="admin-mobile-hidden"> '.e(__('catalog::admin.warehouse.in_stock_suffix')).'</span>');
    }

    /** Na mobile je počet nad nadpisom (F-M-Sklady). */
    public function getPageClasses(): array
    {
        return [...parent::getPageClasses(), 'admin-mhead-top'];
    }
}
