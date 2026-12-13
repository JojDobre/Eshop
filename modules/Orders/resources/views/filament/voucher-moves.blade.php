{{-- Pohyby poukážky: čerpania a vrátenia v objednávkach, na konci nákup (alebo ručné vytvorenie). --}}
@php
    /** @var \Modules\Orders\Models\GiftVoucher $voucher */
    $voucher = $getRecord();
    $usages = \Modules\Orders\Models\GiftVoucherUsage::query()->where('gift_voucher_id', $voucher->id)->with('order')->latest('id')->get();
    $t = fn (string $key, array $replace = []) => __('orders::admin.vouchers.moves.'.$key, $replace);
@endphp
<div class="admin-voucher-moves">
    <div class="admin-voucher-moves-label">{{ $t('title') }}</div>
    @foreach ($usages as $usage)
        <div class="admin-voucher-move">
            <span>{{ $t($usage->amount < 0 ? 'refunded' : 'used', ['order' => $usage->order ? '#'.$usage->order->number : '—']) }}</span>
            <strong @class(['is-plus' => $usage->amount < 0])>{{ $usage->amount < 0 ? '+' : '−' }}{{ format_price(abs($usage->amount), $voucher->currency) }}</strong>
        </div>
    @endforeach
    <div class="admin-voucher-move">
        <span>{{ $voucher->order ? $t('bought', ['order' => '#'.$voucher->order->number]) : $t('created', ['date' => $voucher->created_at?->format('j. n. Y')]) }}</span>
        <strong class="is-plus">+{{ format_price($voucher->initial_amount, $voucher->currency) }}</strong>
    </div>
</div>
