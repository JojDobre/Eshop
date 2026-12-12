{{-- Tlačidlo triedenia vpravo v lište zoznamu („⇅ Najnovšie“) s ponukou možností. --}}
@php
    /** @var array<string, array{label: string}> $sorts */
    $labels = collect($sorts)->map(fn (array $sort) => $sort['label'])->all();
    $default = array_key_first($labels);
@endphp
<div
    class="admin-list-sort"
    x-data="{ labels: @js($labels), fallback: @js(__('admin.list.sort.by_column')) }"
>
    <x-filament::dropdown placement="bottom-end" teleport>
        <x-slot name="trigger">
            <button type="button" class="admin-list-sort-btn">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 4v16M3 8l4-4 4 4M17 20V4M13 16l4 4 4-4"/></svg>
                <span x-text="$wire.tableSort ? fallback : (labels[$wire.listSort] ?? labels[@js($default)])">{{ $labels[$default] }}</span>
            </button>
        </x-slot>

        <x-filament::dropdown.list>
            @foreach ($labels as $key => $label)
                <x-filament::dropdown.list.item
                    tag="button"
                    x-on:click="$wire.setListSort('{{ $key }}'); close()"
                    x-bind:class="{ 'admin-list-sort-active': ! $wire.tableSort && ($wire.listSort || '{{ $default }}') === '{{ $key }}' }"
                >
                    {{ $label }}
                </x-filament::dropdown.list.item>
            @endforeach
        </x-filament::dropdown.list>

        {{-- Zoznam s poradím (napr. poradie výdaja skladov): prepnutie do režimu presúvania. --}}
        @if ($reorderLabel ?? null)
            <x-filament::dropdown.list>
                <x-filament::dropdown.list.item tag="button" x-on:click="$wire.toggleTableReordering(); close()">
                    {{ $reorderLabel }}
                </x-filament::dropdown.list.item>
            </x-filament::dropdown.list>
        @endif
    </x-filament::dropdown>
</div>
