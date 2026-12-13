{{-- Rýchly filter v lište vedľa „Filtre“ (F-Clanky: „Kategória ⌄“). Mení ten istý filter tabuľky ako panel Filtre. --}}
@php
    /** @var array{name: string, label: string, all?: string, options: array<string|int, string>} $filter */
    $all = $filter['all'] ?? __('admin.list.filter_all');
    $path = \Illuminate\Support\Js::from('tableFilters.'.$filter['name'].'.value');
@endphp
<div
    class="admin-toolbar-filter admin-mobile-hidden"
    x-data="{ options: @js(array_map('strval', $filter['options'])), label: @js($filter['label']) }"
>
    <x-filament::dropdown placement="bottom-start" teleport>
        <x-slot name="trigger">
            <button type="button" class="admin-toolbar-filter-btn" x-bind:class="{ 'is-active': $wire.get({{ $path }}) }">
                <span x-text="options[$wire.get({{ $path }})] ?? label">{{ $filter['label'] }}</span>
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
            </button>
        </x-slot>

        <x-filament::dropdown.list class="admin-toolbar-filter-list">
            <x-filament::dropdown.list.item
                tag="button"
                x-on:click="$wire.set({{ $path }}, null); close()"
                x-bind:class="{ 'admin-list-sort-active': ! $wire.get({{ $path }}) }"
            >
                {{ $all }}
            </x-filament::dropdown.list.item>
            @foreach ($filter['options'] as $key => $option)
                <x-filament::dropdown.list.item
                    tag="button"
                    x-on:click="$wire.set({{ $path }}, {{ \Illuminate\Support\Js::from((string) $key) }}); close()"
                    x-bind:class="{ 'admin-list-sort-active': String($wire.get({{ $path }})) === {{ \Illuminate\Support\Js::from((string) $key) }} }"
                >
                    {{ $option }}
                </x-filament::dropdown.list.item>
            @endforeach
        </x-filament::dropdown.list>
    </x-filament::dropdown>
</div>
