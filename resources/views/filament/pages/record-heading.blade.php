{{-- Hlavička detailu: obrázok, názov a údaje pod ním. --}}
<span class="admin-record-heading">
    <span class="admin-record-heading-media">
        @if ($image)
            <img src="{{ $image }}" alt="">
        @else
            <x-filament::icon :icon="$icon" class="admin-record-heading-icon" />
        @endif
    </span>
    <span class="admin-record-heading-text">
        <span class="admin-record-heading-title">{{ $title }}</span>
        @if ($items)
            <span class="admin-record-heading-meta">
                @foreach ($items as $item)
                    <span @class(['admin-record-heading-item', 'is-'.($item['tone'] ?? 'default')])>
                        @if (($item['tone'] ?? null) === 'success' || ($item['tone'] ?? null) === 'muted')
                            <span class="admin-record-heading-dot"></span>
                        @elseif (! empty($item['icon']))
                            <x-filament::icon :icon="$item['icon']" class="admin-record-heading-item-icon" />
                        @endif
                        {{ $item['text'] }}
                    </span>
                @endforeach
            </span>
        @endif
    </span>
</span>
