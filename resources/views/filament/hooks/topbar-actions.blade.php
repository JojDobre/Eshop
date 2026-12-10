{{-- Zvonček (čo čaká na vybavenie) a odkaz na obchod v hornej lište. --}}
@php($attention = \App\Filament\Shell\AdminShell::attention())
<x-filament::dropdown placement="bottom-end" teleport class="admin-bell">
    <x-slot name="trigger">
        <button type="button" class="admin-topbar-btn admin-topbar-icon" aria-label="{{ __('admin.shell.attention') }}" x-tooltip="{ content: @js(__('admin.shell.attention')), theme: $store.theme }">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 8 3 8H3s3-1 3-8"/><path d="M10 20a2 2 0 0 0 4 0"/></svg>
            @if ($attention !== [])
                <span class="admin-bell-dot"></span>
            @endif
        </button>
    </x-slot>
    <x-filament::dropdown.header>{{ __('admin.shell.attention') }}</x-filament::dropdown.header>
    <x-filament::dropdown.list>
        @forelse ($attention as $item)
            <x-filament::dropdown.list.item tag="a" :href="$item['url']" :badge="$item['badge']">
                {{ $item['label'] }}
            </x-filament::dropdown.list.item>
        @empty
            <div class="admin-bell-empty">{{ __('admin.shell.nothing') }}</div>
        @endforelse
    </x-filament::dropdown.list>
</x-filament::dropdown>
<a href="{{ \App\Filament\Shell\AdminShell::storeUrl() }}" target="_blank" rel="noopener" class="admin-topbar-btn admin-topbar-store">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9M18 14v6H4V6h6"/></svg>
    <span>{{ __('admin.shell.store') }}</span>
</a>
