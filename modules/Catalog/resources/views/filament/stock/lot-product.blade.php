{{-- Bunka „Produkt“ v zozname zásob (F-Zasoby): dlaždica, názov, pod ním variant · sklad; na tablete variant · šarža. --}}
@php
    /** @var \Modules\Catalog\Models\StockLot $record */
    $record = $getRecord();
    $tile = \Modules\Catalog\Filament\StockLotTable::tile($record);
    $variant = $record->variant?->name();
    $warehouse = \Modules\Catalog\CatalogFeatures::enabled('warehouses') ? $record->warehouse?->name : null;
    $batch = \Modules\Catalog\CatalogFeatures::enabled('batches') ? $record->batch_number : null;
    $desktop = collect([$variant, $warehouse])->filter()->implode(' · ');
    $tablet = collect([$variant, $batch ?? $warehouse])->filter()->implode(' · ');
@endphp
<div class="admin-lot-product">
    <span class="admin-lot-tile" style="background: {{ $tile['bg'] }}; color: {{ $tile['fg'] }}">{!! $tile['icon'] !!}</span>
    <span class="admin-lot-text">
        <span class="admin-lot-name">{{ $record->product?->name }}</span>
        @if (filled($desktop))
            <span class="admin-lot-desc admin-tablet-hidden">{{ $desktop }}</span>
        @endif
        @if (filled($tablet))
            <span class="admin-lot-desc admin-tablet-only">{{ $tablet }}</span>
        @endif
    </span>
</div>
