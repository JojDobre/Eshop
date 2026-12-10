{{-- Dochádza na sklade: najmenej kusov hore, počet ako štítok vpravo. --}}
@php($data = $this->data())
<x-filament-widgets::widget class="admin-dash-card">
    <section class="admin-card">
        <header class="admin-card-head">
            <h2 class="admin-card-title">{{ __('catalog::admin.low_stock.widget') }}@if ($data['count'] > 0) <span class="admin-muted">({{ $data['count'] }})</span>@endif</h2>
            <a href="{{ $data['url'] }}" class="admin-link">{{ __('catalog::admin.low_stock.all') }}</a>
        </header>
        @if ($data['rows'] === [])
            <p class="admin-widget-empty">{{ __('catalog::admin.low_stock.empty') }}</p>
        @else
            <ul class="admin-product-list">
                @foreach ($data['rows'] as $row)
                    <li>
                        <a href="{{ $row['url'] }}" class="admin-product-row">
                            <span class="admin-thumb">
                                @if ($row['image'])
                                    <img src="{{ $row['image'] }}" alt="" loading="lazy">
                                @else
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 17-5-5-9 8"/></svg>
                                @endif
                            </span>
                            <span class="admin-order-main">
                                <span class="admin-order-title">{{ $row['name'] }}</span>
                                @if ($row['sku'])
                                    <span class="admin-order-sub">{{ $row['sku'] }}</span>
                                @endif
                            </span>
                            <span class="admin-pill {{ $row['quantity'] > 0 ? 'is-warning' : 'is-danger' }}">{{ $row['quantity'] }} {{ __('catalog::admin.pieces') }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</x-filament-widgets::widget>
