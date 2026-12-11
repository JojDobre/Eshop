@php
    $rows = collect($checks)->flatten(1);
    $warnings = $rows->where('status', 'warning')->count();
    $errors = $rows->where('status', 'error')->count();
    $ok = $rows->where('status', 'ok')->count();
    $tone = $errors > 0 ? 'danger' : ($warnings > 0 ? 'warning' : 'success');
    $icon = fn (string $status) => match ($status) {
        'ok' => \Filament\Support\Icons\Heroicon::OutlinedCheck,
        'warning' => \Filament\Support\Icons\Heroicon::OutlinedExclamationTriangle,
        default => \Filament\Support\Icons\Heroicon::OutlinedXCircle,
    };
@endphp
<x-filament-panels::page>
    <div class="admin-status-summary is-{{ $tone }}">
        <span class="admin-status-summary-icon">{{ \Filament\Support\generate_icon_html($errors + $warnings > 0 ? \Filament\Support\Icons\Heroicon::OutlinedHeart : \Filament\Support\Icons\Heroicon::OutlinedCheckBadge) }}</span>
        <div>
            <strong>{{ $errors + $warnings > 0 ? trans_choice('admin.status.summary_attention', $errors + $warnings, ['count' => $errors + $warnings]) : __('admin.status.summary_ok') }}</strong>
            <p>{{ __('admin.status.summary_counts', ['ok' => $ok, 'warnings' => $warnings, 'errors' => $errors]) }}</p>
        </div>
        <x-filament::button color="gray" :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowPath" wire:click="$refresh">{{ __('admin.status.recheck') }}</x-filament::button>
    </div>

    <div class="admin-status-grid">
        @foreach ($checks as $group => $groupRows)
            <x-filament::section :heading="__('admin.status.groups.'.$group)">
                <ul class="admin-status-list">
                    @foreach ($groupRows as $row)
                        <li class="is-{{ $row['status'] }}">
                            <span class="admin-status-icon">{{ \Filament\Support\generate_icon_html($icon($row['status'])) }}</span>
                            <div>
                                <strong>{{ $row['label'] }}</strong>
                                @if (! empty($row['help']) && $row['status'] !== 'ok')
                                    <p>{{ $row['help'] }}</p>
                                @endif
                            </div>
                            <span class="admin-status-value">{{ $row['value'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </x-filament::section>
        @endforeach
    </div>

    <x-filament::section :heading="__('admin.status.cron_setup')" :description="__('admin.status.cron_setup_help')">
        <div class="admin-cron-setup">
            <div>
                <p class="admin-cron-label">{{ __('admin.status.cron_command') }}</p>
                <div class="admin-copy-code is-dark" x-data>
                    <code x-ref="code">{{ $cronCommand }}</code>
                    <button type="button" title="{{ __('admin.status.copy') }}" x-on:click="navigator.clipboard.writeText($refs.code.innerText)">{{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedClipboardDocument) }}</button>
                </div>
            </div>
            <div>
                <p class="admin-cron-label">{{ __('admin.status.web_cron') }}</p>
                <div class="admin-copy-code" x-data>
                    <code x-ref="code">{{ $webCronUrl }}</code>
                    <button type="button" title="{{ __('admin.status.copy') }}" x-on:click="navigator.clipboard.writeText($refs.code.innerText)">{{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedClipboardDocument) }}</button>
                </div>
                <p class="admin-muted-text" style="margin-top: 0.375rem; font-size: 0.75rem;">{{ __('admin.status.web_cron_help') }}</p>
            </div>
        </div>
    </x-filament::section>
</x-filament-panels::page>
