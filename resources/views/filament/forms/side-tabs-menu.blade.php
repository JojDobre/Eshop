{{--
    Mobilný prehľad sekcií detailu (F-M-Produkt): zoznam záložiek v skupinách so súhrnom. Po ťuknutí sa otvorí
    záložka s lištou „‹ Názov Hotovo“ (F-M-Produkt-cena). Stav je na <html>, ktorý Livewire neprekresľuje.
    $groups: list<array{label: ?string, items: list<array{key: ?string, label: string, icon: string, summary: ?string, warning: bool, url: ?string, hint: ?string}>}>
--}}
@php
    $titles = collect($groups)->flatMap(fn ($group) => $group['items'])->filter(fn ($item) => $item['key'])->mapWithKeys(fn ($item) => [$item['key'] => $item['label']])->all();
@endphp
<div
    class="admin-tab-menu"
    wire:ignore.self
    x-bind:class="{ 'is-open': open }"
    x-data="{
        open: ! new URLSearchParams(location.search).has('tab'),
        title: @js($titles)[new URLSearchParams(location.search).get('tab')] ?? '',
        show(key, label) {
            document.querySelector('.admin-side-tabs [data-tab-key=' + key + ']')?.click();
            this.title = label;
            this.open = false;
            window.scrollTo(0, 0);
        },
        back() { this.open = true; window.scrollTo(0, 0); },
        sync() {
            document.documentElement.classList.add('admin-has-tab-menu');
            document.documentElement.classList.toggle('admin-tab-menu-section', ! this.open);
        },
    }"
    x-init="sync(); $watch('open', () => sync())"
    x-on:livewire:navigating.window="document.documentElement.classList.remove('admin-has-tab-menu', 'admin-tab-menu-section')"
>
    <div class="admin-tab-menu-bar">
        <button type="button" class="admin-tab-menu-circle" x-on:click="back()" aria-label="{{ __('catalog::admin.product.menu.back') }}">
            {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::ChevronLeft) }}
        </button>
        <span class="admin-tab-menu-title" x-text="title"></span>
        <button type="button" class="admin-tab-menu-done" x-on:click="back()">{{ __('catalog::admin.product.menu.done') }}</button>
    </div>

    <div class="admin-tab-menu-list">
        @foreach ($groups as $group)
            @if ($group['label'])
                <p class="admin-tab-menu-group">{{ $group['label'] }}</p>
            @endif
            <div class="admin-tab-menu-card">
                @foreach ($group['items'] as $item)
                    @if ($item['url'])
                        <a href="{{ $item['url'] }}" target="_blank" rel="noopener" class="admin-tab-menu-row is-link">
                    @else
                        <button type="button" class="admin-tab-menu-row" x-on:click="show(@js($item['key']), @js($item['label']))">
                    @endif
                        <span class="admin-tab-menu-icon">{{ \Filament\Support\generate_icon_html($item['icon']) }}</span>
                        <span class="admin-tab-menu-text">
                            <span class="admin-tab-menu-label">{{ $item['label'] }}</span>
                            @if ($item['summary'])
                                <span @class(['admin-tab-menu-summary', 'is-warning' => $item['warning']])>{{ $item['summary'] }}</span>
                            @endif
                        </span>
                        @if ($item['warning'])
                            <span class="admin-tab-menu-alert">{{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedExclamationTriangle) }}</span>
                        @endif
                        <span class="admin-tab-menu-chevron">{{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::ChevronRight) }}</span>
                    @if ($item['url'])
                        </a>
                    @else
                        </button>
                    @endif
                @endforeach
            </div>
        @endforeach
    </div>

    <a href="{{ $backUrl }}" class="admin-tab-menu-circle admin-tab-menu-exit" aria-label="{{ __('catalog::admin.product.menu.back') }}">
        {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::ChevronLeft) }}
    </a>
</div>
