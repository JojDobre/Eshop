{{-- Karta „Obchod“: čo čaká na vybavenie a verzia systému. --}}
<x-filament-widgets::widget class="admin-dash-card admin-dash-shop">
    <section class="admin-card">
        <header class="admin-card-head">
            <h2 class="admin-card-title">{{ __('admin.dashboard.shop') }}</h2>
        </header>
        <div class="admin-stat-grid">
            @foreach ($this->tiles() as $tile)
                @php($tag = $tile['url'] ? 'a' : 'div')
                <{{ $tag }} @if ($tile['url']) href="{{ $tile['url'] }}" @endif class="admin-stat">
                    <span class="admin-stat-label">{{ $tile['label'] }}</span>
                    <span class="admin-stat-value">{{ $tile['value'] }}</span>
                    @if ($tile['note'])
                        <span class="admin-stat-note admin-tone-{{ $tile['tone'] }}">{{ $tile['note'] }}</span>
                    @endif
                </{{ $tag }}>
            @endforeach
        </div>
    </section>
</x-filament-widgets::widget>
