{{-- Iniciály zamestnanca alebo ikona miestnosti s farbou z kalendára. --}}
@php
    $record = $getRecord();
    $parts = preg_split('/\s+/u', trim((string) $record->name)) ?: [];
    $initials = mb_strtoupper(collect($parts)->filter()->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode(''));
    $color = $colors[$record->id] ?? '#64748b';
@endphp
<span class="admin-resource-avatar" style="--dot: {{ $color }}">
    @if ($record->type === 'room')
        {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedBuildingStorefront) }}
    @else
        {{ $initials ?: '?' }}
    @endif
</span>
