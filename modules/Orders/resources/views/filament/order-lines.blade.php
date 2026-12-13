{{-- Položky objednávky s fotkou a súčty ako na doklade. --}}
@php
    /** @var \Modules\Orders\Models\Order $order */
    $order = $getRecord();
    $money = fn (int $amount) => \App\Core\Support\Price::format($amount, $order->currency);
@endphp
<div class="admin-order-lines">
    <ul>
        @foreach ($order->items as $item)
            @php($url = $item->product?->mainImageUrl())
            <li>
                <span class="admin-thumb">
                    @if ($url)
                        <img src="{{ $url }}" alt="" loading="lazy">
                    @else
                        {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedPhoto) }}
                    @endif
                </span>
                <span class="admin-order-line-name">
                    <strong>{{ $item->name }}</strong>
                    <span class="admin-mobile-hidden">{{ collect([$item->variant_name, $item->sku])->filter()->implode(' · ') }}</span>
                    <span class="admin-mobile-only">{{ collect([$item->variant_name, $item->quantity.' × '.$money($item->unit_price)])->filter()->implode(' · ') }}</span>
                    @if ($batches = $item->batchesLabel())
                        <span>{{ __('orders::admin.batches', ['batches' => $batches]) }}</span>
                    @endif
                </span>
                <span @class(['admin-order-line-qty', 'admin-mobile-hidden', 'is-multiple' => $item->quantity > 1])>{{ $item->quantity }} × {{ $money($item->unit_price) }}</span>
                <span class="admin-order-line-total">{{ $money($item->total) }}</span>
            </li>
        @endforeach
    </ul>
    <dl class="admin-order-sum">
        <dt>{{ __('orders::admin.subtotal') }}</dt><dd>{{ $money($order->subtotal) }}</dd>
        @if ($order->discount > 0)
            <dt>{{ __('orders::admin.discount') }}@if ($order->coupon_code) · {{ __('orders::admin.coupons.coupon') }} <strong>{{ $order->coupon_code }}</strong>@endif</dt>
            <dd class="is-discount">−{{ $money($order->discount) }}</dd>
        @endif
        <dt>{{ __('orders::admin.shipping') }} · {{ $order->shipping_method_name }}</dt><dd>{{ $money($order->shipping_price) }}</dd>
        <dt>{{ $order->payment_method_name }}</dt><dd>{{ $money($order->payment_fee) }}</dd>
        <dt class="is-total">{{ __('orders::admin.total') }}</dt><dd class="is-total">{{ $money($order->total) }}</dd>
    </dl>
</div>
