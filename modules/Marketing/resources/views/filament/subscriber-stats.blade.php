{{-- Súhrnné karty odberateľov: prihlásení, čakajúci, odhlásení a prepojenie so službou. --}}
<div class="admin-kpis">
    @foreach ($stats as $stat)
        <div class="admin-kpi">
            <span class="admin-kpi-label">{{ $stat['label'] }}</span>
            <span class="admin-kpi-value">{{ $stat['value'] }}</span>
            @if ($stat['note'])
                <span @class(['admin-kpi-note', 'admin-muted-text' => ! $stat['tone'], 'admin-text-'.$stat['tone'] => $stat['tone']])>{{ $stat['note'] }}</span>
            @endif
        </div>
    @endforeach
</div>
