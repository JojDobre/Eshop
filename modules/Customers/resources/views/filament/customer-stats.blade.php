{{-- Súhrn zákazníka: počet objednávok, útrata, priemerná a posledná objednávka (zrušené sa nerátajú). --}}
@php
    $stats = \Modules\Customers\Filament\Resources\Customers\CustomerResource::stats($getRecord());
@endphp
<div class="admin-kpis is-pairs">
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
