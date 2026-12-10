{{-- Súhrnné karty nástenky; na mobile je prvá (tržby) veľká a ostatné malé vedľa seba. --}}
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
                @isset($card['orders'])
                    <span class="admin-kpi-extra">{{ $card['orders'] }}</span>
                @endisset
            </{{ $tag }}>
        @endforeach
    </div>
</x-filament-widgets::widget>
