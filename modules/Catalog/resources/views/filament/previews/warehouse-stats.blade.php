{{-- Úprava skladu (F-Sklady): počet kusov a šarží v sklade. --}}
@php
    /** @var \Modules\Catalog\Models\Warehouse $record */
    $record = $getRecord();
    $pieces = (int) $record->lots()->sum('quantity');
    $lots = $record->lots()->where('quantity', '>', 0)->count();
@endphp
<div class="admin-panel-stats">
    <div>
        <span>{{ __('catalog::admin.warehouse.in_stock') }}</span>
        <strong>{{ __('catalog::admin.warehouse.pieces', ['count' => \Modules\Catalog\Filament\Resources\Warehouses\WarehouseResource::formatPieces($pieces)]) }}</strong>
    </div>
    <div>
        <span>{{ __('catalog::admin.warehouse.lots') }}</span>
        <strong>{{ $lots }}</strong>
    </div>
</div>
