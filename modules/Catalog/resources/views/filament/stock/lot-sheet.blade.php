{{-- Detail šarže (F-M-Zasoby-uprava): karta produktu s počtom a údaje šarže. --}}
@php
    use Modules\Catalog\CatalogFeatures;
    use Modules\Catalog\Filament\StockLotTable;

    /** @var \Modules\Catalog\Models\StockLot $record */
    $record = $getRecord();
    $tile = StockLotTable::tile($record);
    $desc = collect([$record->variant?->name(), CatalogFeatures::enabled('warehouses') ? $record->warehouse?->name : null])->filter()->implode(' · ');
    $batches = CatalogFeatures::enabled('batches');
@endphp
<div class="admin-lot-sheet-body">
    <div class="admin-lot-card">
        <span class="admin-lot-tile" style="background: {{ $tile['bg'] }}; color: {{ $tile['fg'] }}">{!! $tile['icon'] !!}</span>
        <span class="admin-lot-text">
            <span class="admin-lot-name">{{ $record->product?->name }}</span>
            @if (filled($desc))
                <span class="admin-lot-desc">{{ $desc }}</span>
            @endif
        </span>
        <b class="admin-lot-qty">{{ __('catalog::admin.lots.pieces', ['count' => $record->quantity]) }}</b>
    </div>
    @if ($batches)
        <dl class="admin-lot-facts">
            <dt>{{ StockLotTable::t('batch_number') }}</dt>
            <dd class="admin-lot-batch">{{ $record->batch_number ?? '—' }}</dd>
            <dt>{{ StockLotTable::t('produced_at') }}</dt>
            <dd>{{ $record->produced_at?->format('j. n. Y') ?? '—' }}</dd>
            <dt>{{ StockLotTable::t('expires_at') }}</dt>
            <dd @class(['is-danger' => $record->isExpired(), 'is-warning' => ! $record->isExpired() && $record->expires_at && $record->daysToExpiry() <= StockLotTable::warningDays()])>{{ $record->expires_at?->format('j. n. Y') ?? StockLotTable::t('no_expiry') }}</dd>
        </dl>
    @endif
</div>
