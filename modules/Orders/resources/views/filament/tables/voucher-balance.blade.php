{{-- Zostatok poukážky z pôvodnej hodnoty s pruhom čerpania. --}}
@php
    $voucher = $getRecord();
    $ratio = $voucher->initial_amount > 0 ? max(0, min(1, $voucher->balance / $voucher->initial_amount)) : 0;
    $expired = $voucher->expires_at?->isPast();
@endphp
<div class="admin-usage">
    <span>
        <strong>{{ \App\Core\Support\Price::format($voucher->balance, $voucher->currency) }}</strong>
        <span class="admin-tone-muted">{{ __('orders::admin.vouchers.of') }} {{ \App\Core\Support\Price::format($voucher->initial_amount, $voucher->currency) }}</span>
    </span>
    <span class="admin-meter {{ $expired ? 'is-muted' : '' }}"><i style="width: {{ round($ratio * 100) }}%"></i></span>
</div>
