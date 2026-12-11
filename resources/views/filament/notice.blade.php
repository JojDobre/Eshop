{{-- Zvýraznené upozornenie (fialové s okrajom) – napr. „Sekcia je vložená na 6 miestach“. --}}
<div @class(['admin-notice', 'is-'.($tone ?? 'violet')])>
    {{ \Filament\Support\generate_icon_html($icon ?? \Filament\Support\Icons\Heroicon::OutlinedSquare3Stack3d) }}
    <p>{{ $text }}</p>
</div>
