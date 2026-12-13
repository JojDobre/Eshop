{{-- Súhrn zákazníka: počet objednávok, útrata, priemerná a posledná objednávka (zrušené sa nerátajú). --}}
@php
    $stats = \Modules\Customers\Filament\Resources\Customers\CustomerResource::stats($getRecord());
@endphp
{{-- Mobil (F-M-Zakaznik): rýchle Zavolať / Napísať a plávajúce tlačidlo späť na zoznam. --}}
@php($customer = $getRecord())
<div class="admin-customer-quick admin-mobile-only">
    @if ($customer->phone)
        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $customer->phone) }}" class="admin-customer-quick-btn">{{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedPhone) }}{{ __('customers::admin.quick.call') }}</a>
    @endif
    <a href="mailto:{{ $customer->email }}" class="admin-customer-quick-btn">{{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedEnvelope) }}{{ __('customers::admin.quick.write') }}</a>
    <a href="{{ \Modules\Customers\Filament\Resources\Customers\CustomerResource::getUrl('index') }}" class="admin-mobile-back" aria-label="{{ __('customers::admin.quick.back') }}">{{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::ChevronLeft) }}</a>
</div>
<div class="admin-kpis is-pairs admin-customer-kpis">
    <div class="admin-kpi">
        <span class="admin-kpi-label">{{ __('customers::admin.orders') }}</span>
        <span class="admin-kpi-value">{{ $stats['count'] }}</span>
    </div>
    <div class="admin-kpi">
        <span class="admin-kpi-label">{{ __('customers::admin.stats.spent') }}</span>
        <span class="admin-kpi-value">{{ $stats['spent'] }}</span>
    </div>
    <div class="admin-kpi">
        <span class="admin-kpi-label">{{ __('customers::admin.stats.average') }}</span>
        <span class="admin-kpi-value">{{ $stats['average'] ?? '—' }}</span>
    </div>
    <div class="admin-kpi">
        <span class="admin-kpi-label">{{ __('customers::admin.stats.last') }}</span>
        <span class="admin-kpi-value">{{ $stats['last'] ?? '—' }}</span>
    </div>
</div>
