{{-- Na vybavenie: nové objednávky so stavom platby. --}}
@php($data = $this->data())
<x-filament-widgets::widget class="admin-dash-card">
    <section class="admin-card">
        <header class="admin-card-head">
            <div>
                <h2 class="admin-card-title">{{ __('orders::admin.widget.to_process') }} <span class="admin-muted">({{ $data['summary']['total'] }})</span></h2>
                @if ($data['summary']['total'] > 0)
                    <p class="admin-card-sub">{{ __('orders::admin.widget.paid_unpaid', ['paid' => $data['summary']['paid'], 'unpaid' => $data['summary']['unpaid']]) }}</p>
                @endif
            </div>
            <a href="{{ $data['url'] }}" class="admin-link">{{ __('orders::admin.dashboard.all') }}</a>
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
                                <span class="admin-order-sub">{{ $row['when'] }}@if ($row['details']) · {{ $row['details'] }}@endif</span>
                            </span>
                            <span class="admin-status {{ $row['paid'] ? 'is-success' : 'is-warning' }}">
                                {{ $row['paid'] ? __('orders::admin.dashboard.paid') : ($row['reminded'] ? __('orders::admin.dashboard.reminded') : __('orders::admin.dashboard.awaiting_payment')) }}
                            </span>
                            <span class="admin-order-total">{{ $row['total'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
            <footer class="admin-card-foot">
                <a href="{{ $data['url'] }}" class="admin-link">{{ __('orders::admin.dashboard.all_orders') }}</a>
                @if ($data['settings_url'] && $data['summary']['unpaid'] > 0)
                    <a href="{{ $data['settings_url'] }}" class="admin-link admin-link-muted">{{ __('orders::admin.dashboard.unpaid_settings') }}</a>
                @endif
            </footer>
        @endif
    </section>
</x-filament-widgets::widget>
