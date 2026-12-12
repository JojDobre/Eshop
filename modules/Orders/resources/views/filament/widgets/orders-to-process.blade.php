{{--
    Na vybavenie: nové objednávky so stavom platby.
    PC: súhrn vedľa nadpisu a odkaz vpravo; tablet: súhrn pod nadpisom a odkaz dole; mobil: nadpis nad kartou.
--}}
@php($data = $this->data())
<x-filament-widgets::widget class="admin-dash-card admin-dash-orders">
    <header class="admin-dash-mhead">
        <h2>{{ __('orders::admin.widget.to_process') }} <span class="admin-muted">({{ $data['summary']['total'] }})</span></h2>
        <a href="{{ $data['url'] }}" class="admin-link">{{ __('orders::admin.dashboard.all') }}</a>
        @if ($data['summary']['total'] > 0)
            <p>{{ __('orders::admin.widget.paid_unpaid', ['paid' => $data['summary']['paid'], 'unpaid' => $data['summary']['unpaid']]) }}</p>
        @endif
    </header>
    <section class="admin-card">
        <header class="admin-card-head admin-otp-head">
            <h2 class="admin-card-title">{{ __('orders::admin.widget.to_process') }} <span class="admin-muted">({{ $data['summary']['total'] }})</span></h2>
            @if ($data['summary']['total'] > 0)
                <p class="admin-card-sub">{{ __('orders::admin.widget.paid_unpaid', ['paid' => $data['summary']['paid'], 'unpaid' => $data['summary']['unpaid']]) }}</p>
            @endif
            <a href="{{ $data['url'] }}" class="admin-link admin-otp-all">{{ __('orders::admin.dashboard.show_all') }}</a>
        </header>
        @if ($data['rows'] === [])
            <p class="admin-widget-empty">{{ __('orders::admin.widget.all_done') }}</p>
        @else
            <ul class="admin-order-list">
                @foreach ($data['rows'] as $row)
                    <li>
                        <a href="{{ $row['url'] }}" class="admin-order-row">
                            <span class="admin-avatar {{ $row['paid'] ? 'is-success' : 'is-warning' }}" aria-hidden="true">{{ $row['initials'] }}</span>
                            <span class="admin-order-main">
                                <span class="admin-order-title"><span class="admin-order-number">#{{ $row['number'] }} · </span>{{ $row['customer'] }}</span>
                                <span class="admin-order-sub admin-mobile-hidden">{{ $row['when'] }}@if ($row['details']) · {{ $row['details'] }}@endif</span>
                                <span class="admin-order-sub admin-mobile-only">{{ $row['when'] }} · {{ $row['paid'] ? __('orders::admin.dashboard.paid_short') : __('orders::admin.dashboard.unpaid_short') }}</span>
                            </span>
                            <span class="admin-status {{ $row['paid'] ? 'is-success' : 'is-warning' }}">
                                {{ $row['paid'] ? __('orders::admin.dashboard.paid') : ($row['reminded'] ? __('orders::admin.dashboard.reminded') : __('orders::admin.dashboard.awaiting_payment')) }}
                            </span>
                            <span class="admin-order-total">{{ $row['total'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
            <a href="{{ $data['url'] }}" class="admin-otp-foot">
                {{ __('orders::admin.dashboard.all_orders') }}
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
            </a>
        @endif
    </section>
</x-filament-widgets::widget>
