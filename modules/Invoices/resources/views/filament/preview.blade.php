{{-- Náhľad dokladu v bočnom paneli zoznamu: zmenšený doklad a údaje o ňom. --}}
@php
    /** @var \Modules\Invoices\Models\Invoice $invoice */
    $s = $invoice->supplier;
    $c = $invoice->customer;
    $price = fn (int $amount) => format_price($amount, $invoice->currency);
@endphp
<div class="admin-doc">
    <div class="admin-doc-paper">
        <div class="admin-doc-head">
            <strong>{{ $invoice->type->getLabel() }}</strong>
            <span class="admin-doc-number">{{ $invoice->number }}</span>
        </div>
        <div class="admin-doc-parties">
            <div>
                <span>{{ __('invoices::invoices.supplier') }}</span>
                {{ $s['name'] ?? '' }}<br>{{ trim(($s['street'] ?? '').', '.($s['city'] ?? ''), ', ') }}
            </div>
            <div>
                <span>{{ __('invoices::invoices.customer') }}</span>
                {{ ($c['company'] ?? null) ?: ($c['name'] ?? '') }}<br>{{ trim(($c['street'] ?? '').', '.($c['city'] ?? ''), ', ') }}
            </div>
        </div>
        <div class="admin-doc-lines">
            @foreach ($invoice->lines as $line)
                <div><span>{{ $line['name'] }}@if (abs($line['quantity']) > 1) {{ abs($line['quantity']) }}×@endif</span><span>{{ $price($line['total']) }}</span></div>
            @endforeach
        </div>
        <div class="admin-doc-total"><span>{{ __('invoices::invoices.total') }}</span><span>{{ $price($invoice->total) }}</span></div>
    </div>

    <dl class="admin-doc-meta">
        @if ($invoice->order)
            <dt>{{ __('invoices::admin.order') }}</dt>
            <dd><a href="{{ \Modules\Orders\Filament\Resources\Orders\OrderResource::getUrl('view', ['record' => $invoice->order]) }}">#{{ $invoice->order->number }}</a></dd>
        @endif
        <dt>{{ __('invoices::admin.issued_at') }}</dt>
        <dd>{{ \App\Filament\Tables\AdminColumns::relativeDay($invoice->issued_at) }}</dd>
        @if ($invoice->due_at)
            <dt>{{ __('invoices::admin.due_at') }}</dt>
            <dd>{{ $invoice->due_at->format('j. n. Y') }}</dd>
        @endif
        <dt>{{ __('invoices::admin.sent_at') }}</dt>
        <dd>{{ $invoice->sent_at ? __('invoices::admin.sent_on', ['date' => $invoice->sent_at->format('j. n. Y H:i')]) : __('invoices::admin.not_sent') }}</dd>
    </dl>
</div>
