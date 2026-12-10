{{-- Kontakt zákazníka s kopírovaním e-mailu a telefónu. --}}
@php
    /** @var \Modules\Customers\Models\Customer $customer */
    $customer = $getRecord();
    $contacts = array_filter([
        ['icon' => \Filament\Support\Icons\Heroicon::OutlinedEnvelope, 'href' => 'mailto:'.$customer->email, 'text' => $customer->email],
        $customer->phone ? ['icon' => \Filament\Support\Icons\Heroicon::OutlinedPhone, 'href' => 'tel:'.preg_replace('/\s+/', '', $customer->phone), 'text' => $customer->phone] : null,
    ]);
@endphp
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
