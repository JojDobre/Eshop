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

        @foreach ($this->sections() as $group)
            <section class="admin-settings-section" x-show="any($el)">
                <header class="admin-settings-section-head">
                    <h2>{{ $group['section']->label() }}</h2>
                    <p>{{ $group['section']->description() }}</p>
                </header>

                <div class="admin-settings-grid">
                    @foreach ($group['tiles'] as $tile)
                        @php($haystack = mb_strtolower($tile['label'].' '.$tile['description'].' '.$tile['keywords']))
                        <a href="{{ $tile['url'] }}" class="admin-settings-tile" data-tile
                            data-search="{{ $haystack }}"
                            x-show="hit($el)">
                            <x-filament::icon :icon="$tile['icon']" class="admin-settings-icon" />
                            <span class="admin-settings-body">
                                <span class="admin-settings-label">{{ $tile['label'] }}</span>
                                <span class="admin-settings-desc">{{ $tile['description'] }}</span>
                                @if ($tile['status'])
                                    <x-filament::badge :color="$tile['status']->color" size="sm" class="admin-settings-status">{{ $tile['status']->label }}</x-filament::badge>
                                @endif
                            </span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endforeach

        <p class="admin-settings-empty" x-cloak
            x-show="!any($root)">{{ __('admin.settings_hub.no_results') }}</p>
    </div>
</x-filament-panels::page>
