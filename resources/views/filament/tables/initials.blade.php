{{-- Farebný štvorček s iniciálami názvu (výrobca, zákazník, sklad). --}}
@php
    $name = (string) ($getRecord()->name ?? $getState() ?? '');
    $parts = preg_split('/\s+/u', trim($name)) ?: [];
    $initials = mb_strtoupper(collect($parts)->filter()->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode(''));
    $tones = ['primary', 'info', 'success', 'danger', 'warning'];
    $tone = $tones[crc32($name) % count($tones)];
@endphp
<span class="admin-initials is-{{ $tone }}">{{ $initials ?: '?' }}</span>
