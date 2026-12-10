{{-- Zákazník žiadosti: počet objednávok a koľkátá reklamácia, kontakt. --}}
@php
    /** @var \Modules\Returns\Models\ReturnRequest $request */
    $request = $getRecord();
    $order = $request->order;
    $orders = \Modules\Orders\Models\Order::query()->where('email', $order->email)->count();
    $nth = \Modules\Returns\Models\ReturnRequest::query()
        ->whereHas('order', fn ($query) => $query->where('email', $order->email))
        ->where('id', '<=', $request->id)->count();
    $initials = collect(preg_split('/\s+/', trim($order->billing_name)))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
    $contacts = array_filter([
        ['icon' => \Filament\Support\Icons\Heroicon::OutlinedEnvelope, 'href' => 'mailto:'.$order->email, 'text' => $order->email],
        $order->phone ? ['icon' => \Filament\Support\Icons\Heroicon::OutlinedPhone, 'href' => 'tel:'.preg_replace('/\s+/', '', $order->phone), 'text' => $order->phone] : null,
    ]);
    $customerUrl = \Modules\Orders\Filament\Resources\Orders\OrderResource::customerUrl($order);
@endphp
<div class="admin-order-card">
    <a @if ($customerUrl) href="{{ $customerUrl }}" @endif class="admin-order-person">
        <span class="admin-initials is-success">{{ $initials }}</span>
        <span>
            <strong>{{ $order->billing_name }}</strong>
            <span>{{ trans_choice('returns::admin.customer_orders', $orders, ['count' => $orders]) }} · {{ __('returns::admin.nth_request', ['count' => $nth]) }}</span>
        </span>
        @if ($customerUrl)
            {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::ChevronRight) }}
        @endif
    </a>
    <ul class="admin-order-contact">
        @foreach ($contacts as $contact)
            <li x-data>
                {{ \Filament\Support\generate_icon_html($contact['icon']) }}
                <a href="{{ $contact['href'] }}">{{ $contact['text'] }}</a>
                <button type="button" x-on:click="window.navigator.clipboard.writeText(@js($contact['text'])); $tooltip(@js(__('orders::admin.customer_card.copied')))" title="{{ __('orders::admin.customer_card.copy') }}">
                    {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedClipboardDocument) }}
                </button>
            </li>
        @endforeach
    </ul>
</div>
