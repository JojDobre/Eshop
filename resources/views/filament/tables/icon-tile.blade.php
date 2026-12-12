{{-- Ikona záznamu v jemnom štvorčeku (voliteľne farebnom, napr. zelená pri formulároch). --}}
@php($tone = $tone ?? null)
<span @class(['admin-thumb', 'is-'.$tone => filled($tone)])>{{ \Filament\Support\generate_icon_html($getState()) }}</span>
