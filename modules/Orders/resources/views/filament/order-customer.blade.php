{{-- Karta zákazníka v detaile objednávky: meno, koľkátá objednávka, kontakt a adresy. --}}
@php
    /** @var \Modules\Orders\Models\Order $order */
    $order = $getRecord();
    $previous = \Modules\Orders\Models\Order::query()->where('email', $order->email)->where('id', '<=', $order->id);
    $number = (clone $previous)->count();
    $spent = (int) \Modules\Orders\Models\Order::query()->where('email', $order->email)->where('currency', $order->currency)->sum('total');
    $initials = collect(preg_split('/\s+/', trim($order->billing_name)))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
    $customerUrl = $customerUrl ?? null;
    $country = fn (?string $code) => $code ? __('countries.'.$code) : null;
@endphp
<div class="admin-order-card">
    <a @if ($customerUrl) href="{{ $customerUrl }}" @endif class="admin-order-person">
        <span class="admin-initials is-primary">{{ $initials }}</span>
        <span>
            <strong>{{ $order->billing_name }}</strong>
            <span>{{ __('orders::admin.customer_card.nth', ['count' => $number]) }} · {{ __('orders::admin.customer_card.spent', ['amount' => \App\Core\Support\Price::format($spent, $order->currency)]) }}</span>
        </span>
        @if ($customerUrl)
            {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::ChevronRight) }}
        @endif
    </a>
    <ul class="admin-order-contact">
        <li x-data>
            {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedEnvelope) }}
            <a href="mailto:{{ $order->email }}">{{ $order->email }}</a>
            <button type="button" x-on:click="window.navigator.clipboard.writeText(@js($order->email)); $tooltip(@js(__('orders::admin.customer_card.copied')))" title="{{ __('orders::admin.customer_card.copy') }}">
                {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedClipboardDocument) }}
            </button>
        </li>
        @if ($order->phone)
            <li x-data>
                {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedPhone) }}
                <a href="tel:{{ preg_replace('/\s+/', '', $order->phone) }}">{{ $order->phone }}</a>
                <button type="button" x-on:click="window.navigator.clipboard.writeText(@js($order->phone)); $tooltip(@js(__('orders::admin.customer_card.copied')))" title="{{ __('orders::admin.customer_card.copy') }}">
                    {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedClipboardDocument) }}
                </button>
            </li>
        @endif
    </ul>
    <div class="admin-order-address">
        <span>{{ __('orders::admin.billing_address') }}</span>
        @if ($order->billing_company)
            {{ $order->billing_company }}<br>
        @endif
        {{ $order->billing_name }}<br>
        {{ $order->billing_street }}, {{ trim($order->billing_zip.' '.$order->billing_city) }}<br>
        {{ $country($order->billing_country) }}
        @if ($order->billing_company_id || $order->billing_tax_id || $order->billing_vat_id)
            <small>{{ collect([
                $order->billing_company_id ? __('orders::admin.company_id').': '.$order->billing_company_id : null,
                $order->billing_tax_id ? __('orders::admin.tax_id').': '.$order->billing_tax_id : null,
                $order->billing_vat_id ? __('orders::admin.vat_id').': '.$order->billing_vat_id : null,
            ])->filter()->implode(', ') }}</small>
        @endif
    </div>
    <div class="admin-order-address">
        <span>{{ __('orders::admin.shipping_address') }}</span>
        @if ($order->shipping_street)
            {{ $order->shipping_name }}<br>
            {{ $order->shipping_street }}, {{ trim($order->shipping_zip.' '.$order->shipping_city) }}<br>
            {{ $country($order->shipping_country) }}
        @else
            {{ __('orders::admin.same_as_billing') }}
        @endif
    </div>
</div>
