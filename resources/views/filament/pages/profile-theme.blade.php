{{-- Vzhľad administrácie (podľa systému / svetlý / tmavý) – segmentový ovládač, ukladá sa v prehliadači. --}}
@php
    $modes = [
        'system' => \Filament\Support\Icons\Heroicon::OutlinedComputerDesktop,
        'light' => \Filament\Support\Icons\Heroicon::OutlinedSun,
        'dark' => \Filament\Support\Icons\Heroicon::OutlinedMoon,
    ];
@endphp
<div class="admin-profile-theme">
    <p class="fi-fo-field-label-content">{{ __('admin.profile.theme') }}</p>
    <div
        x-data="{ theme: null }"
        x-init="
            $watch('theme', () => $dispatch('theme-changed', theme))
            theme = localStorage.getItem('filament:theme:mode') || @js(filament()->getDefaultThemeMode()->value)
        "
        role="radiogroup"
        aria-label="{{ __('admin.profile.theme') }}"
        class="admin-segmented admin-theme-modes"
    >
        @foreach ($modes as $mode => $icon)
            <button
                type="button"
                role="radio"
                x-on:click="theme = @js($mode)"
                x-bind:aria-checked="theme === @js($mode) ? 'true' : 'false'"
                x-bind:class="{ 'is-active': theme === @js($mode) }"
            >
                {{ \Filament\Support\generate_icon_html($icon, attributes: new \Illuminate\View\ComponentAttributeBag(['class' => 'size-4'])) }}
                {{ __('admin.profile.theme_'.$mode) }}
            </button>
        @endforeach
    </div>
</div>
