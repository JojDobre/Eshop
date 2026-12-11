<x-filament-panels::page>
    {{-- Vyhľadávanie filtruje dlaždice podľa názvu, popisu a kľúčových slov priamo v prehliadači. --}}
    <div x-data="{
        q: '',
        hit(el) { const q = this.q.toLowerCase().trim(); return !q || q.split(/\s+/).every(w => el.dataset.search.includes(w)) },
        any(root) { return [...root.querySelectorAll('[data-tile]')].some(t => this.hit(t)) },
    }" class="admin-settings-hub">
        <div class="admin-settings-search">
            <x-filament::input.wrapper prefix-icon="heroicon-m-magnifying-glass">
                <x-filament::input type="search" x-model="q" :placeholder="__('admin.settings_hub.search')" :aria-label="__('admin.settings_hub.search')" />
            </x-filament::input.wrapper>
        </div>

        @php($missing = collect($this->sections())->flatMap(fn ($group) => $group['tiles'])->filter(fn ($tile) => $tile['status']?->color === 'warning'))
        @foreach ($missing->take(1) as $tile)
            <div class="admin-notice is-warning admin-settings-alert">
                {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedExclamationTriangle) }}
                <span><strong>{{ \Illuminate\Support\Str::ucfirst($tile['status']->label) }}.</strong> {{ __('admin.settings_hub.missing_hint', ['tile' => $tile['label']]) }} <a href="{{ $tile['url'] }}">{{ __('admin.settings_hub.fix_in', ['tile' => $tile['label']]) }}</a></span>
            </div>
        @endforeach

        @foreach ($this->sections() as $group)
            <section class="admin-settings-section" x-show="any($el)">
                <header class="admin-settings-section-head">
                    <h2>{{ $group['section']->label() }}</h2>
                    <p>{{ $group['section']->description() }}</p>
                </header>

                <div class="admin-settings-grid">
                    @foreach ($group['tiles'] as $tile)
                        @php($haystack = mb_strtolower($tile['label'].' '.$tile['description'].' '.$tile['keywords']))
                        <a href="{{ $tile['url'] }}" @class(['admin-settings-tile', 'is-warning' => $tile['status']?->color === 'warning']) data-tile
                            data-search="{{ $haystack }}"
                            x-show="hit($el)">
                            <span class="admin-settings-head">
                                <span class="admin-settings-icon-tile"><x-filament::icon :icon="$tile['icon']" class="admin-settings-icon" /></span>
                                <span class="admin-settings-label">{{ $tile['label'] }}</span>
                            </span>
                            <span class="admin-settings-desc">{{ $tile['description'] }}</span>
                            @if ($tile['status'])
                                <span class="admin-pill admin-pill-dot admin-settings-status is-{{ $tile['status']->color === 'gray' ? 'gray' : $tile['status']->color }}">{{ $tile['status']->label }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </section>
        @endforeach

        <p class="admin-settings-empty" x-cloak
            x-show="!any($root)">{{ __('admin.settings_hub.no_results') }}</p>
    </div>
</x-filament-panels::page>
