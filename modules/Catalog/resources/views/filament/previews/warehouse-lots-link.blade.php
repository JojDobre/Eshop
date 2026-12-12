{{-- Odkaz na zásoby skladu (F-Sklady): ikona balíka, text a „Otvoriť“. --}}
@php
    $record = $getRecord();
@endphp
<a class="admin-panel-link" href="{{ \Modules\Catalog\Filament\Resources\StockLots\StockLotResource::getUrl('index', ['filters' => ['warehouse_id' => ['value' => $record->getKey()]]]) }}">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7 12 3l9 4-9 4z"/><path d="M3 7v10l9 4 9-4V7"/><path d="M12 11v10"/></svg>
    <span>{{ __('catalog::admin.warehouse.lots_link') }}</span>
    <b>{{ __('catalog::admin.warehouse.open') }}</b>
</a>
