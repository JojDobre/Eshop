@php
    /** @var \Modules\Orders\Models\Order $order */
    $order = $getRecord();
    $items = $order->items;
    $shown = $items->take(3);
@endphp
<div class="admin-thumbs" title="{{ $items->map(fn ($item) => $item->quantity.'× '.$item->fullName())->implode(', ') }}">
    @foreach ($shown as $item)
        @php($url = $item->product?->mainImageUrl())
        <span class="admin-thumb admin-thumb-sm">
            @if ($url)
                <img src="{{ $url }}" alt="" loading="lazy">
            @else
                {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedPhoto) }}
            @endif
        </span>
    @endforeach
    @if ($items->count() > 3)
        <span class="admin-thumb admin-thumb-sm admin-thumb-more">+{{ $items->count() - 3 }}</span>
    @endif
</div>
