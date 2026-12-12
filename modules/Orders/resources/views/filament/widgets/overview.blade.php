{{-- Súhrnné karty nástenky (PC a tablet); na mobile podľa návrhu karta tržieb s krivkou, tri dlaždice a tlačidlá. --}}
@php($mobile = $this->mobile())
<x-filament-widgets::widget class="admin-kpis-widget">
    <div class="admin-kpis">
        @foreach ($this->cards() as $card)
            @php($tag = $card['url'] ? 'a' : 'div')
            <{{ $tag }} @if ($card['url']) href="{{ $card['url'] }}" @endif class="admin-kpi admin-kpi-{{ $card['key'] }}">
                <span class="admin-kpi-label">{{ $card['label'] }}</span>
                <span class="admin-kpi-value">{{ $card['value'] }}@isset($card['unit'])<span class="admin-kpi-unit"> {{ $card['unit'] }}</span>@endisset</span>
                @if ($card['note'])
                    <span class="admin-kpi-note admin-tone-{{ $card['tone'] }}">{{ $card['note'] }}</span>
                @endif
            </{{ $tag }}>
        @endforeach
    </div>

    <div class="admin-dash-mobile">
        <div class="admin-dash-hero">
            <span class="admin-dash-hero-label">{{ __('orders::admin.widget.revenue_today') }}</span>
            <span class="admin-dash-hero-row">
                <span class="admin-dash-hero-value">{{ $mobile['revenue'] }}</span>
                @if ($mobile['spark'])
                    <svg width="120" height="38" viewBox="0 0 120 38" fill="none" aria-hidden="true"><path d="M{{ $mobile['spark'] }}" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                @endif
            </span>
            <span class="admin-dash-hero-meta">
                @if ($mobile['change'])
                    <span class="admin-dash-hero-pill">{{ $mobile['change'] }}</span>
                @endif
                <span>{{ $mobile['orders'] }}</span>
            </span>
        </div>
        <div class="admin-dash-tiles">
            @foreach ($mobile['tiles'] as $tile)
                <a href="{{ $tile['url'] }}" class="admin-dash-tile">
                    <span class="admin-dash-tile-value is-{{ $tile['tone'] }}">{{ $tile['value'] }}</span>
                    <span class="admin-dash-tile-label">{{ $tile['label'] }}</span>
                </a>
            @endforeach
        </div>
        <div class="admin-dash-buttons">
            <a href="{{ $mobile['orders_url'] }}" class="admin-dash-button is-primary">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h12l1 18H5z"/><path d="M9 7a3 3 0 0 0 6 0"/></svg>
                {{ __('admin.dashboard.orders') }}
            </a>
            @if ($mobile['new_product_url'])
                <a href="{{ $mobile['new_product_url'] }}" class="admin-dash-button">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    {{ __('admin.dashboard.new_product') }}
                </a>
            @endif
        </div>
    </div>
</x-filament-widgets::widget>
