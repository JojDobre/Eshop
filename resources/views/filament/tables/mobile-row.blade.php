{{-- Riadok zoznamu na telefóne (návrh F-M-*): dlaždica, názov, údaj alebo upozornenie, ikona upozornenia a šípka. --}}
@php
    /** @var array{tile: array<string, string>, title: string, meta: string, warning: ?string} $row */
    $row = $getState();
    $tile = $row['tile'];
    // Štítok: text (sivý), alebo ['text' => …, 'tone' => info|warning|gray].
    $badge = filled($row['badge'] ?? null) ? (is_array($row['badge']) ? $row['badge'] : ['text' => $row['badge'], 'tone' => 'gray']) : null;
    $amount = filled($row['amount'] ?? null) ? (is_array($row['amount']) ? $row['amount'] : ['text' => $row['amount'], 'tone' => null]) : null;
@endphp
<span @class(['admin-mrow', 'has-group' => filled($row['group'] ?? null)])>
    @if (filled($row['group'] ?? null))
        <span class="admin-mrow-group">{{ $row['group'] }}</span>
    @endif
    <span @class(['admin-mrow-tile', 'is-date' => filled($tile['date'] ?? null)]) style="background: {{ $tile['bg'] ?? 'transparent' }}; color: {{ $tile['fg'] ?? '#ffffff' }}">
        @if (filled($tile['date'] ?? null))
            {{-- Dátum ako v kalendári: deň v týždni a číslo dňa (F-M-Rezervacie). --}}
            <small>{{ $tile['date'][0] }}</small>{{ $tile['date'][1] }}
        @elseif (filled($tile['icon'] ?? null))
            {!! $tile['icon'] !!}
        @elseif (filled($tile['dot'] ?? null))
            <i style="background: {{ $tile['dot'] }}"></i>
        @else
            {{ $tile['text'] ?? '' }}
        @endif
    </span>
    <span class="admin-mrow-text">
        <span class="admin-mrow-title">{{ $row['title'] }}</span>
        <span class="admin-mrow-meta">
            @if (filled($row['warning']))
                <span class="admin-mrow-warning">{{ $row['warning'] }}</span>
            @else
                {{ $row['meta'] }}
            @endif
        </span>
    </span>
    @if ($badge)
        <span class="admin-pill is-{{ $badge['tone'] }} admin-mrow-badge"><i aria-hidden="true"></i>{{ $badge['text'] }}</span>
    @endif
    @if (filled($row['warning']))
        <span class="admin-mrow-alert" aria-hidden="true">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 2 20h20z"/><path d="M12 10v4M12 17h.01"/></svg>
        </span>
    @endif
    @if ($amount)
        <span @class(['admin-mrow-amount', 'is-'.$amount['tone'] => filled($amount['tone'])])>{{ $amount['text'] }}</span>
    @else
    <span class="admin-mrow-chevron" aria-hidden="true">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m9 6 6 6-6 6"/></svg>
    </span>
    @endif
</span>
