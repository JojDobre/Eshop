{{-- Posledné pohyby šarže (F-M-Zasoby-uprava): doklad, kedy, zmena. --}}
@php
    use Modules\Catalog\Filament\StockLotTable;
    use Modules\Catalog\Models\StockMovement;

    /** @var \Modules\Catalog\Models\StockLot $record */
    $record = $getRecord();
    $movements = $record->movements()->latest('id')->limit(5)->get();
@endphp
<div class="admin-lot-moves">
    <div class="admin-lot-moves-head">{{ StockLotTable::t('movements') }}</div>
    @forelse ($movements as $movement)
        <div class="admin-lot-move">
            <span class="admin-lot-move-label">
                @if ($movement->type === StockMovement::ORDER && filled($movement->reference))
                    {{ StockLotTable::t('order_movement', ['number' => $movement->reference]) }}
                @elseif ($movement->type === StockMovement::RECEIPT)
                    {{ StockLotTable::t('receive') }}
                @else
                    {{ __('catalog::admin.stock.types.'.$movement->type) }}
                @endif
            </span>
            <span class="admin-lot-move-date">{{ $movement->created_at->isToday() ? StockLotTable::t('today') : $movement->created_at->format('j. n.') }}</span>
            <b @class(['admin-lot-move-qty', 'is-plus' => $movement->quantity > 0])>{{ $movement->quantity > 0 ? '+'.$movement->quantity : '−'.abs($movement->quantity) }}</b>
        </div>
    @empty
        <div class="admin-lot-move admin-lot-move-empty">{{ StockLotTable::t('no_movements') }}</div>
    @endforelse
</div>
