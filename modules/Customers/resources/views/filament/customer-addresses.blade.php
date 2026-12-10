{{-- Fakturačná a doručovacia adresa zákazníka (z jeho účtu). --}}
@php
    /** @var \Modules\Customers\Models\Customer $customer */
    $customer = $getRecord();
    $lines = fn (?array $address) => collect([
        $address['company'] ?? null,
        $address['name'] ?? null,
        $address['street'] ?? null,
        trim(($address['zip'] ?? '').' '.($address['city'] ?? '')),
        filled($address['country'] ?? null) ? __('countries.'.$address['country']) : null,
    ])->filter()->values();
    $ids = fn (?array $address) => collect([
        filled($address['company_id'] ?? null) ? __('orders::admin.company_id').' '.$address['company_id'] : null,
        filled($address['tax_id'] ?? null) ? __('orders::admin.tax_id').' '.$address['tax_id'] : null,
        filled($address['vat_id'] ?? null) ? __('orders::admin.vat_id').' '.$address['vat_id'] : null,
    ])->filter()->implode(' · ');
    $billing = $lines($customer->billing_address);
    $shipping = $lines($customer->shipping_address);
@endphp
<div class="admin-order-card">
    <div class="admin-order-address is-first">
        <span>{{ __('customers::admin.billing_address') }}</span>
        @forelse ($billing as $line)
            {{ $line }}<br>
        @empty
            {{ __('customers::admin.address_empty') }}
        @endforelse
        @if ($ids($customer->billing_address))
            <small>{{ $ids($customer->billing_address) }}</small>
        @endif
    </div>
    <div class="admin-order-address">
        <span>{{ __('customers::admin.shipping_address') }}</span>
        @if ($shipping->isEmpty() || $shipping->all() === $billing->all())
            {{ __('customers::admin.same_as_billing') }}
        @else
            @foreach ($shipping as $line)
                {{ $line }}<br>
            @endforeach
        @endif
    </div>
</div>
