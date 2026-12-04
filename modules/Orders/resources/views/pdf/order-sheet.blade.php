{{-- Objednávka na tlač pre obchodníka: kontakt, adresy, doprava, položky a sumy. --}}
@php
    $t = fn (string $key) => __('orders::admin.sheet.'.$key);
    $money = fn (int $amount) => \App\Core\Support\Price::format($amount, $order->currency, app()->getLocale());
    $country = fn (?string $code) => $code ? __('countries.'.$code) : null;
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ $t('title') }} {{ $order->number }}</title>
    <style>
        @page { margin: 28px 32px; }
        * { font-family: 'DejaVu Sans', sans-serif; }
        body { font-size: 9.5px; color: #18181b; line-height: 1.45; }
        h1 { font-size: 18px; margin: 0; }
        .muted { color: #71717a; }
        .grid { width: 100%; border-collapse: collapse; }
        .grid td { vertical-align: top; padding: 0 6px 0 0; }
        .box { border: 1px solid #e4e4e7; border-radius: 6px; padding: 8px 10px; }
        .label { font-size: 8px; text-transform: uppercase; letter-spacing: .04em; color: #71717a; margin-bottom: 3px; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 16px; }
        table.items th { text-align: left; font-size: 8px; text-transform: uppercase; color: #71717a; border-bottom: 1px solid #d4d4d8; padding: 6px 4px; }
        table.items td { border-bottom: 1px solid #f4f4f5; padding: 7px 4px; vertical-align: top; }
        .r { text-align: right; }
        .check { width: 12px; height: 12px; border: 1px solid #a1a1aa; display: inline-block; }
        .totals { width: 45%; margin-left: 55%; border-collapse: collapse; margin-top: 10px; }
        .totals td { padding: 3px 4px; }
        .grand td { font-size: 13px; font-weight: bold; border-top: 1px solid #d4d4d8; padding-top: 6px; }
        .note { margin-top: 14px; border-left: 3px solid #f59e0b; padding: 6px 10px; background: #fffbeb; }
    </style>
</head>
<body>
    <table class="grid">
        <tr>
            <td style="width: 60%">
                <h1>{{ $t('title') }} {{ $order->number }}</h1>
                <div class="muted" style="margin-top: 2px">{{ $t('date') }}: {{ $order->created_at->format('j. n. Y H:i') }}@if ($order->market) · {{ $t('market') }}: {{ $order->market->name }}@endif</div>
            </td>
            <td class="r">
                <strong>{{ $company->company_name ?: $shopName }}</strong><br>
                <span class="muted">{{ collect([$company->street, trim(($company->zip ?? '').' '.($company->city ?? ''))])->filter()->implode(', ') }}</span>
            </td>
        </tr>
    </table>

    <table class="grid" style="margin-top: 16px">
        <tr>
            <td style="width: 33%">
                <div class="box">
                    <div class="label">{{ $t('customer') }}</div>
                    <strong>{{ $order->billing_name }}</strong><br>
                    {{ $order->email }}<br>
                    {{ $order->phone }}
                </div>
            </td>
            <td style="width: 33%">
                <div class="box">
                    <div class="label">{{ $t('billing') }}</div>
                    @if ($order->billing_company)<strong>{{ $order->billing_company }}</strong><br>@endif
                    {{ $order->billing_street }}<br>
                    {{ $order->billing_zip }} {{ $order->billing_city }}<br>
                    {{ $country($order->billing_country) }}
                    @if ($order->billing_company_id)<br>{{ $t('company_id') }}: {{ $order->billing_company_id }}@endif
                    @if ($order->billing_tax_id)<br>{{ $t('tax_id') }}: {{ $order->billing_tax_id }}@endif
                    @if ($order->billing_vat_id)<br>{{ $t('vat_id') }}: {{ $order->billing_vat_id }}@endif
                </div>
            </td>
            <td style="width: 34%">
                <div class="box">
                    <div class="label">{{ $order->hasShippingAddress() ? $t('shipping_address') : $t('delivery') }}</div>
                    @if ($order->hasShippingAddress())
                        <strong>{{ $order->shipping_name }}</strong><br>
                        {{ $order->shipping_street }}<br>
                        {{ $order->shipping_zip }} {{ $order->shipping_city }}<br>
                        {{ $country($order->shipping_country) }}
                    @elseif ($order->shipping_details)
                        {!! nl2br(e($order->shipping_details)) !!}
                    @endif
                </div>
            </td>
        </tr>
    </table>

    <table class="grid" style="margin-top: 8px">
        <tr>
            <td style="width: 50%"><span class="label">{{ $t('delivery') }}:</span> <strong>{{ $order->shipping_method_name }}</strong></td>
            <td><span class="label">{{ $t('payment') }}:</span> <strong>{{ $order->payment_method_name }}</strong> ({{ $order->payment_status->getLabel() }})</td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th style="width: 16px"></th>
                <th>{{ $t('item') }}</th>
                <th>{{ $t('sku') }}</th>
                <th class="r">{{ $t('qty') }}</th>
                <th class="r">{{ $t('unit') }}</th>
                <th class="r">{{ $t('total') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td><span class="check" title="{{ $t('packed') }}"></span></td>
                    <td>{{ $item->fullName() }}@if ($batches = $item->batchesLabel())<br><span class="muted">{{ $batches }}</span>@endif</td>
                    <td class="muted">{{ $item->sku }}</td>
                    <td class="r"><strong>{{ $item->quantity }}</strong></td>
                    <td class="r">{{ $money($item->unit_price) }}</td>
                    <td class="r">{{ $money($item->total) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td>{{ $t('subtotal') }}</td><td class="r">{{ $money($order->subtotal) }}</td></tr>
        @if ($order->discount > 0)
            <tr><td>{{ $t('discount') }}@if ($order->coupon_code) ({{ $order->coupon_code }})@endif</td><td class="r">−{{ $money($order->discount) }}</td></tr>
        @endif
        <tr><td>{{ $t('shipping') }}</td><td class="r">{{ $money($order->shipping_price) }}</td></tr>
        @if ($order->payment_fee > 0)
            <tr><td>{{ $t('payment_fee') }}</td><td class="r">{{ $money($order->payment_fee) }}</td></tr>
        @endif
        @if ($order->voucher_amount > 0)
            <tr><td>{{ $t('voucher') }}</td><td class="r">−{{ $money($order->voucher_amount) }}</td></tr>
        @endif
        <tr class="grand"><td>{{ $t('grand_total') }}</td><td class="r">{{ $money($order->total - $order->voucher_amount) }}</td></tr>
    </table>

    @if ($order->customer_note)
        <div class="note"><div class="label">{{ $t('note') }}</div>{!! nl2br(e($order->customer_note)) !!}</div>
    @endif

    @if ($fields !== [])
        <div style="margin-top: 12px">
            <div class="label">{{ $t('fields') }}</div>
            @foreach ($fields as $name => $value)
                <div>{{ $name }}: <strong>{{ $value }}</strong></div>
            @endforeach
        </div>
    @endif
</body>
</html>
