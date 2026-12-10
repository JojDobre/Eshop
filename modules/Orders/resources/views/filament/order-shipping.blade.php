{{-- Karta dopravy: spôsob, miesto doručenia a cena. --}}
@php
    /** @var \Modules\Orders\Models\Order $order */
    $order = $getRecord();
    $icon = match ($order->shipping_type) {
        \Modules\Shipping\ShippingType::Pickup => \Filament\Support\Icons\Heroicon::OutlinedBuildingStorefront,
        \Modules\Shipping\ShippingType::PickupPoint => \Filament\Support\Icons\Heroicon::OutlinedMapPin,
        \Modules\Shipping\ShippingType::None => \Filament\Support\Icons\Heroicon::OutlinedCloudArrowDown,
        default => \Filament\Support\Icons\Heroicon::OutlinedTruck,
    };
@endphp
<div class="admin-order-shipping">
    <span class="admin-order-shipping-icon">{{ \Filament\Support\generate_icon_html($icon) }}</span>
    <span>
        <strong>{{ $order->shipping_method_name }}</strong>
        @if ($order->shipping_details)
            <span>{{ $order->shipping_details }}</span>
        @endif
        <small>{{ \App\Core\Support\Price::format($order->shipping_price, $order->currency) }}</small>
    </span>
</div>
