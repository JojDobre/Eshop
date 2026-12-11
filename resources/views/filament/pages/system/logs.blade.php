@php
    $counts = $this->tabCounts();
    $entry = $this->selectedEntry();
    $t = fn (string $key, array $replace = []) => __('admin.logs.'.$key, $replace);
@endphp
<x-filament-panels::page>
    <x-filament::tabs class="admin-page-tabs">
        @foreach (['all' => __('admin.tabs.all'), 'errors' => $t('tab_errors'), 'warnings' => $t('tab_warnings'), 'info' => $t('tab_info')] as $key => $label)
            <x-filament::tabs.item :active="$tab === $key" :badge="$counts[$key]" wire:click="$set('tab', '{{ $key }}')">{{ $label }}</x-filament::tabs.item>
        @endforeach
    </x-filament::tabs>

    <div @class(['admin-report-layout' => $entry])>
        <div class="admin-backups-main" data-compact-width="560">{{ $this->table }}</div>

        @if ($entry)
            <div class="admin-report-side">
                <x-filament::section>
                    <div class="admin-log-detail-head">
                        <div>
                            <strong>{{ $t('detail_heading') }}</strong>
                            <p class="admin-muted-text">{{ $entry['date']?->format('j. n. Y H:i:s') }} · {{ $entry['level'] }}</p>
                        </div>
                        <x-filament::icon-button :icon="\Filament\Support\Icons\Heroicon::XMark" color="gray" wire:click="$set('selected', null)" :label="__('admin.logs.close')" />
                    </div>
                    <p class="admin-log-message">{{ $entry['message'] }}</p>
                    @if (filled($entry['details']))
                        <div x-data>
                            <pre class="admin-log-trace" x-ref="trace">{{ $entry['details'] }}</pre>
                            <x-filament::button color="gray" size="sm" :icon="\Filament\Support\Icons\Heroicon::OutlinedClipboardDocument" x-on:click="navigator.clipboard.writeText($refs.trace.innerText)" style="margin-top: 0.75rem;">{{ __('admin.status.copy') }}</x-filament::button>
                        </div>
                    @endif
                </x-filament::section>
            </div>
        @endif
    </div>
</x-filament-panels::page>
