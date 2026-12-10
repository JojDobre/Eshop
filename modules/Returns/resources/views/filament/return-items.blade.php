{{-- Vracaný alebo reklamovaný tovar s fotkou a cenou z objednávky. --}}
@php
    /** @var \Modules\Returns\Models\ReturnRequest $request */
    $request = $getRecord();
    $order = $request->order->loadMissing('items.product');
    $orderItems = $order->items->keyBy('id');
@endphp
<div class="admin-order-lines">
    <ul>
        @foreach ($request->items ?? [] as $line)
            @php
                $item = $orderItems->get($line['order_item_id'] ?? null);
                $url = $item?->product?->mainImageUrl();
            @endphp
            <li>
                <span class="admin-thumb">
                    @if ($url)
                        <img src="{{ $url }}" alt="" loading="lazy">
                    @else
                        {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedPhoto) }}
                    @endif
                </span>
                <span class="admin-order-line-name">
                    <strong>{{ $item?->name ?? $line['name'] }}</strong>
                    @if ($item)
                        <span>{{ collect([$item->variant_name, $item->sku])->filter()->implode(' · ') }}</span>
                    @endif
                </span>
                <span @class(['admin-order-line-qty', 'is-multiple' => $line['quantity'] > 1])>{{ $line['quantity'] }} ×</span>
                <span class="admin-order-line-total">{{ $item ? format_price($item->unit_price * $line['quantity'], $order->currency) : '' }}</span>
            </li>
        @endforeach
    </ul>
</div>
