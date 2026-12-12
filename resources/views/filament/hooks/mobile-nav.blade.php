{{--
    Navigácia na menších obrazovkách: na tablete bočný pás s ikonami, na mobile spodná lišta.
    „Viac“ otvorí ponuku so všetkými časťami administrácie (dlaždice podľa skupín a vyhľadávanie v menu).
--}}
@php
    use App\Filament\Shell\AdminShell;

    $icon = fn ($icon) => $icon ? (\Filament\Support\generate_icon_html($icon)?->toHtml() ?? '') : '';
    $bar = AdminShell::bar();
    $rail = AdminShell::bar(rail: true);
    $settings = AdminShell::settings();
    $barKeys = array_column($bar, 'key');
    $groups = collect(AdminShell::groups())
        ->filter(fn (array $group) => filled($group['label']))
        ->map(fn (array $group) => [...$group, 'items' => array_values(array_filter($group['items'], fn (array $item) => ! in_array($item['key'], $barKeys, true)))])
        ->filter(fn (array $group) => $group['items'] !== [])
        // Predaj (skupina so zákazníkmi) je v ponuke prvý, ako v návrhu.
        ->sortBy(fn (array $group) => in_array('customers', array_column($group['items'], 'key'), true) ? 0 : 1)
        ->values();
    // Ikony a krátke názvy dlaždíc podľa návrhu (ostatné položky majú ikonu a názov z menu).
    $tileIcons = [
        'customers' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M18 14a6 6 0 0 1 3.5 6"/>',
        'coupons' => '<path d="M19 5 5 19"/><circle cx="7" cy="7" r="2.5"/><circle cx="17" cy="17" r="2.5"/>',
        'gift-vouchers' => '<rect x="3" y="8" width="18" height="5" rx="1"/><path d="M5 13v8h14v-8M12 8v13M12 8c-2-4-6-4-6-1.5S10 8 12 8c2 0 6 1 6-1.5S14 4 12 8"/>',
        'invoices' => '<path d="M6 2h9l5 5v15H6z"/><path d="M14 2v6h6M9 13h8M9 17h8"/>',
        'categories' => '<path d="M3 12V3h9l9 9-9 9z"/><circle cx="7.5" cy="7.5" r="1.5"/>',
        'custom-fields' => '<path d="m12 3 9 5-9 5-9-5z"/><path d="m3 13 9 5 9-5"/>',
        'warehouses' => '<path d="M3 21V9l9-5 9 5v12"/><path d="M7 21v-7h10v7M7 17h10"/>',
        'reviews' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'pages' => '<path d="M6 2h9l5 5v15H6z"/><path d="M14 2v6h6M9 13h8M9 17h8"/>',
        'themes' => '<circle cx="12" cy="12" r="9"/><circle cx="8" cy="10" r="1.2"/><circle cx="12" cy="7.5" r="1.2"/><circle cx="16" cy="10" r="1.2"/><path d="M12 21a3 3 0 0 1 0-6h2"/>',
        'media' => '<path d="M3 6h6l2 2h10v11H3z"/>',
        'system/updates' => '<path d="M20 11a8 8 0 0 0-14.5-4.5L4 8M4 13a8 8 0 0 0 14.5 4.5L20 16"/><path d="M4 4v4h4M20 20v-4h-4"/>',
    ];
    $tileIcon = fn (array $item) => isset($tileIcons[$item['key']])
        ? '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$tileIcons[$item['key']].'</svg>'
        : $icon($item['icon']);
    $tileLabel = fn (array $item) => \Illuminate\Support\Facades\Lang::has('admin.shell.short.'.$item['key']) ? __('admin.shell.short.'.$item['key']) : $item['label'];
    $brand = filament()->getBrandName();
@endphp

<div x-data="{ more: false, q: '' }" x-on:keydown.escape.window="more = false" x-on:admin-more-search.window="more = true; $nextTick(() => $refs.moreQ.focus())" class="admin-mnav">
    {{-- Tablet: bočný pás --}}
    <nav class="admin-rail" aria-label="{{ __('filament-panels::layout.navigation.label') }}">
        <a href="{{ filament()->getHomeUrl() }}" class="admin-rail-brand" aria-label="{{ $brand }}">{{ mb_substr((string) $brand, 0, 1) }}</a>
        @foreach ($rail as $item)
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
            <input type="search" x-model="q" x-ref="moreQ" placeholder="{{ __('admin.shell.search_menu') }}" aria-label="{{ __('admin.shell.search_menu') }}">
        </label>
        @foreach ($groups as $group)
            <section class="admin-more-group" x-show="! q || $el.innerText.toLocaleLowerCase().includes(q.toLocaleLowerCase())">
                <h2>{{ $group['label'] }}</h2>
                <div class="admin-more-grid">
                    @foreach ($group['items'] as $item)
                        <a href="{{ $item['url'] }}" data-key="{{ $item['key'] }}" @class(['admin-more-tile', 'is-active' => $item['active']]) x-show="! q || $el.innerText.toLocaleLowerCase().includes(q.toLocaleLowerCase())">
                            <span class="admin-more-tile-icon">{!! $tileIcon($item) !!}@if ($item['badge'])<span class="admin-mnav-badge">{{ $item['badge'] }}</span>@endif</span>
                            <span>{{ $tileLabel($item) }}</span>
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
