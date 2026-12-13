{{-- Hlavička detailu: obrázok, názov a údaje pod ním. --}}
<span class="admin-record-heading">
    <span @class(['admin-record-heading-media', 'is-'.$tone, 'is-initials' => $initials && ! $image])>
        @if ($image)
            <img src="{{ $image }}" alt="">
        @elseif ($initials)
            {{ $initials }}
        @else
            <x-filament::icon :icon="$icon" class="admin-record-heading-icon" />
        @endif
    </span>
    <span class="admin-record-heading-text">
        <span class="admin-record-heading-title">
            {{ $title }}
            @foreach ($badges as $badge)
                <span class="admin-record-heading-badge is-{{ $badge['color'] }}">{{ $badge['text'] }}</span>
            @endforeach
        </span>
        @if ($items)
            <span class="admin-record-heading-meta">
                @foreach ($items as $item)
                    {{-- Údaj s odkazom (napr. „42 správ“ vedie na zoznam správ) --}}
                    <{{ empty($item['url']) ? 'span' : 'a' }} @if (! empty($item['url'])) href="{{ $item['url'] }}" @endif @class(['admin-record-heading-item', 'is-'.($item['tone'] ?? 'default'), 'is-link' => ! empty($item['url'])])>
                        @if (($item['tone'] ?? null) === 'success' || ($item['tone'] ?? null) === 'muted')
                            <span class="admin-record-heading-dot"></span>
                        @elseif (! empty($item['icon']))
                            <x-filament::icon :icon="$item['icon']" class="admin-record-heading-item-icon" />
                        @endif
                        {{ $item['text'] }}
                    </{{ empty($item['url']) ? 'span' : 'a' }}>
                @endforeach
            </span>
        @endif
    </span>
</span>
