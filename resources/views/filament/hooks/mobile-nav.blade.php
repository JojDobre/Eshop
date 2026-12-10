{{--
    Navigácia na menších obrazovkách: na tablete bočný pás s ikonami, na mobile spodná lišta.
    „Viac“ otvorí ponuku so všetkými časťami administrácie (dlaždice podľa skupín a vyhľadávanie v menu).
--}}
@php
    use App\Filament\Shell\AdminShell;

    $bar = AdminShell::bar();
    $settings = AdminShell::settings();
    $barKeys = array_column($bar, 'key');
    $groups = collect(AdminShell::groups())
        ->filter(fn (array $group) => filled($group['label']))
        ->map(fn (array $group) => [...$group, 'items' => array_values(array_filter($group['items'], fn (array $item) => ! in_array($item['key'], $barKeys, true)))])
        ->filter(fn (array $group) => $group['items'] !== [])
        ->values();
    $brand = filament()->getBrandName();
    $icon = fn ($icon) => $icon ? (\Filament\Support\generate_icon_html($icon)?->toHtml() ?? '') : '';
@endphp

<div x-data="{ more: false, q: '' }" x-on:keydown.escape.window="more = false" class="admin-mnav">
    {{-- Tablet: bočný pás --}}
    <nav class="admin-rail" aria-label="{{ __('filament-panels::layout.navigation.label') }}">
        <a href="{{ filament()->getHomeUrl() }}" class="admin-rail-brand" aria-label="{{ $brand }}">{{ mb_substr((string) $brand, 0, 1) }}</a>
        @foreach ($bar as $item)
            <a href="{{ $item['url'] }}" @class(['admin-rail-item', 'is-active' => $item['active']]) @if ($item['active']) aria-current="page" @endif>
                <span class="admin-mnav-icon">{!! $icon($item['icon']) !!}@if ($item['badge'])<span class="admin-mnav-badge">{{ $item['badge'] }}</span>@endif</span>
                <span class="admin-mnav-label">{{ $item['short'] }}</span>
            </a>
        @endforeach
        <button type="button" x-on:click="more = true" class="admin-rail-item" x-bind:class="{ 'is-active': more }">
            <span class="admin-mnav-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="4" y="4" width="6.5" height="6.5" rx="1.5"/><rect x="13.5" y="4" width="6.5" height="6.5" rx="1.5"/><rect x="4" y="13.5" width="6.5" height="6.5" rx="1.5"/><rect x="13.5" y="13.5" width="6.5" height="6.5" rx="1.5"/></svg></span>
            <span class="admin-mnav-label">{{ __('admin.shell.more') }}</span>
        </button>
        <span class="admin-rail-spacer"></span>
        @if ($settings)
            <a href="{{ $settings['url'] }}" @class(['admin-rail-item', 'is-active' => $settings['active']])>
                <span class="admin-mnav-icon">{!! $icon($settings['icon']) !!}</span>
                <span class="admin-mnav-label">{{ $settings['label'] }}</span>
            </a>
        @endif
    </nav>

    {{-- Mobil: spodná lišta --}}
    <nav class="admin-tabbar" aria-label="{{ __('filament-panels::layout.navigation.label') }}">
        @foreach ($bar as $item)
            <a href="{{ $item['url'] }}" @class(['admin-tab', 'is-active' => $item['active']]) x-bind:class="{ 'is-dimmed': more }" @if ($item['active']) aria-current="page" @endif>
                <span class="admin-mnav-icon">{!! $icon($item['icon']) !!}@if ($item['badge'])<span class="admin-mnav-badge">{{ $item['badge'] }}</span>@endif</span>
                <span class="admin-mnav-label">{{ $item['short'] }}</span>
            </a>
        @endforeach
        <button type="button" x-on:click="more = ! more" class="admin-tab" x-bind:class="{ 'is-active': more }" x-bind:aria-expanded="more.toString()">
            <span class="admin-mnav-icon" x-show="! more"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="4" y="4" width="6.5" height="6.5" rx="1.5"/><rect x="13.5" y="4" width="6.5" height="6.5" rx="1.5"/><rect x="4" y="13.5" width="6.5" height="6.5" rx="1.5"/><rect x="13.5" y="13.5" width="6.5" height="6.5" rx="1.5"/></svg></span>
            <span class="admin-mnav-icon" x-show="more" x-cloak><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg></span>
            <span class="admin-mnav-label" x-text="more ? @js(__('admin.shell.close')) : @js(__('admin.shell.more'))">{{ __('admin.shell.more') }}</span>
        </button>
    </nav>

    {{-- Ponuka „Viac“ --}}
    <div class="admin-more-scrim" x-show="more" x-transition.opacity x-on:click="more = false" x-cloak></div>
    <div class="admin-more" x-show="more" x-transition:enter="admin-more-enter" x-transition:enter-start="admin-more-from" x-transition:leave="admin-more-enter" x-transition:leave-end="admin-more-from" x-cloak role="dialog" aria-modal="true" aria-label="{{ __('admin.shell.more') }}" x-trap.noscroll="more">
        <span class="admin-more-grip" aria-hidden="true"></span>
        <label class="admin-more-search">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input type="search" x-model="q" placeholder="{{ __('admin.shell.search_menu') }}" aria-label="{{ __('admin.shell.search_menu') }}">
        </label>
        @foreach ($groups as $group)
            <section class="admin-more-group" x-show="! q || $el.innerText.toLocaleLowerCase().includes(q.toLocaleLowerCase())">
                <h2>{{ $group['label'] }}</h2>
                <div class="admin-more-grid">
                    @foreach ($group['items'] as $item)
                        <a href="{{ $item['url'] }}" @class(['admin-more-tile', 'is-active' => $item['active']]) x-show="! q || $el.innerText.toLocaleLowerCase().includes(q.toLocaleLowerCase())">
                            <span class="admin-more-tile-icon">{!! $icon($item['icon']) !!}@if ($item['badge'])<span class="admin-mnav-badge">{{ $item['badge'] }}</span>@endif</span>
                            <span>{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endforeach
        <div class="admin-more-rows">
            @if ($settings)
                <a href="{{ $settings['url'] }}" class="admin-more-row">
                    {!! $icon($settings['icon']) !!}<span>{{ $settings['label'] }}</span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
                </a>
            @endif
            <a href="{{ filament()->getProfileUrl() }}" class="admin-more-row">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg><span>{{ __('filament-panels::auth/pages/edit-profile.label') }}</span>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
            </a>
            <a href="{{ \App\Filament\Shell\AdminShell::storeUrl() }}" target="_blank" rel="noopener" class="admin-more-row">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9M18 14v6H4V6h6"/></svg><span>{{ __('admin.shell.store') }}</span>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
            </a>
        </div>
    </div>
</div>
