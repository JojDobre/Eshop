{{-- Detail poukážky (F-M-Poukazky-uprava): kód, zostatok z pôvodnej hodnoty a kopírovanie kódu. --}}
@php
    /** @var \Modules\Orders\Models\GiftVoucher $voucher */
    $voucher = $getRecord();
    $code = $voucher->formattedCode();
@endphp
<div class="admin-voucher-preview admin-voucher-card">
    <span class="admin-voucher-preview-icon">{{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedGift) }}</span>
    <div>
        <strong class="admin-voucher-card-code">{{ $code }}</strong>
        <span>{{ __('orders::admin.vouchers.remaining', ['balance' => \App\Core\Support\Price::format($voucher->balance, $voucher->currency), 'total' => \App\Core\Support\Price::format($voucher->initial_amount, $voucher->currency)]) }}</span>
    </div>
    <button type="button" class="admin-voucher-card-copy" x-on:click="window.navigator.clipboard.writeText(@js($code)); $tooltip(@js(__('orders::admin.vouchers.copied')), { timeout: 1500 })" aria-label="{{ __('orders::admin.vouchers.copy') }}">
        {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedSquare2Stack) }}
    </button>
</div>
