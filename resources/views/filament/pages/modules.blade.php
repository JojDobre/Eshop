@php $counts = $this->tabCounts(); @endphp
<x-filament-panels::page>
    @if ($this->isSafeMode())
        <div role="alert" class="admin-notice is-warning">{{ __('admin.modules.safe_mode') }}</div>
    @endif

    <x-filament::tabs class="admin-page-tabs">
        @foreach (['all' => __('admin.tabs.all'), 'enabled' => __('admin.modules.tab_enabled'), 'disabled' => __('admin.modules.tab_disabled'), 'problem' => __('admin.modules.tab_problem')] as $key => $label)
            <x-filament::tabs.item :active="$tab === $key" :badge="$counts[$key]" wire:click="$set('tab', '{{ $key }}')">
                {{ $label }}
            </x-filament::tabs.item>
        @endforeach
    </x-filament::tabs>

    {{ $this->table }}
</x-filament-panels::page>
