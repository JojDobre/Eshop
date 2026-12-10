{{-- Posledné objednávky zákazníka; všetky otvorí zoznam objednávok vyhľadaný podľa e-mailu. --}}
@php
    /** @var \Modules\Customers\Models\Customer $customer */
    $customer = $getRecord();
    $orders = $customer->orders()->limit(\Modules\Customers\Filament\Resources\Customers\CustomerResource::RECENT_ORDERS)->get();
@endphp
<div class="admin-customer-orders">
    @forelse ($orders as $order)
        <a href="{{ \Modules\Orders\Filament\Resources\Orders\OrderResource::getUrl('view', ['record' => $order]) }}" class="admin-customer-order">
            <span>
                <strong>#{{ $order->number }}</strong>
                <small>{{ \App\Filament\Tables\AdminColumns::relativeDay($order->created_at) }}</small>
            </span>
            <span class="admin-customer-order-status">
                <x-filament::badge :color="$order->status->getColor()" class="admin-dot-badge">{{ $order->status->getLabel() }}</x-filament::badge>
            </span>
            <span class="admin-customer-order-total">{{ format_price($order->total, $order->currency) }}</span>
        </a>
    @empty
        <p class="admin-customer-empty">{{ __('customers::admin.no_orders') }}</p>
    @endforelse
</div>
