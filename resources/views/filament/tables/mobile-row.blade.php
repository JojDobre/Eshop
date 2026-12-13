{{-- Riadok zoznamu na telefóne (návrh F-M-*): dlaždica, názov, údaj alebo upozornenie, ikona upozornenia a šípka. --}}
@php
    /** @var array{tile: array<string, string>, title: string, meta: string, warning: ?string} $row */
    $row = $getState();
    $tile = $row['tile'];
@endphp
<span class="admin-mrow">
    <span class="admin-mrow-tile" style="background: {{ $tile['bg'] }}; color: {{ $tile['fg'] ?? '#ffffff' }}">
        @if (filled($tile['icon'] ?? null))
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
    @if (filled($row['badge'] ?? null))
        <span class="admin-pill is-gray admin-mrow-badge"><i aria-hidden="true"></i>{{ $row['badge'] }}</span>
    @endif
    @if (filled($row['warning']))
        <span class="admin-mrow-alert" aria-hidden="true">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 2 20h20z"/><path d="M12 10v4M12 17h.01"/></svg>
        </span>
    @endif
    <span class="admin-mrow-chevron" aria-hidden="true">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m9 6 6 6-6 6"/></svg>
    </span>
</span>
