{{-- Záložky modulov; na telefóne sa zobrazujú pod vyhľadávaním (F-M-Moduly). --}}
@php $counts = $this->tabCounts(); @endphp
<x-filament::tabs class="admin-page-tabs {{ $class ?? '' }}">
    @foreach (['all' => __('admin.tabs.all'), 'enabled' => __('admin.modules.tab_enabled'), 'disabled' => __('admin.modules.tab_disabled'), 'problem' => __('admin.modules.tab_problem')] as $key => $label)
        <x-filament::tabs.item :active="$this->tab === $key" :badge="$counts[$key]" wire:click="$set('tab', '{{ $key }}')">
            {{ $label }}
        </x-filament::tabs.item>
    @endforeach
</x-filament::tabs>
