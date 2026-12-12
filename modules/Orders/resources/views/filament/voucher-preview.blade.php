{{-- Náhľad vytváranej poukážky: hodnota a informácia, že kód vznikne automaticky. --}}
@php
    $amount = $get('amount');
    $currency = $get('currency') ?: app(\App\Core\Support\CurrencyContext::class)->current();
    $minor = is_numeric($amount) ? \App\Core\Support\Price::toMinor((string) $amount, $currency) : 0;
@endphp
<div class="admin-voucher-preview">
    <span class="admin-voucher-preview-icon">{{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedGift) }}</span>
    <div>
        <strong>{{ \App\Core\Support\Price::format($minor, $currency) }}</strong>
        <span>{{ __('orders::admin.vouchers.auto_code') }}</span>
    </div>
</div>
