@php
    $o = $this->overview();
    $t = fn (string $key, array $replace = []) => __('admin.backups.'.$key, $replace);
@endphp
<x-filament-panels::page>
    <div class="admin-report-layout">
        <div class="admin-backups-main" data-compact-width="560">
            <div class="admin-kpi-strip">
                <div>
                    <span class="admin-kpi-strip-icon is-success">{{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedCheck) }}</span>
                    <div><small>{{ $t('last_backup') }}</small><strong>{{ $o['last'] }}</strong></div>
                </div>
                <div>
                    <span @class(['admin-kpi-strip-icon', 'is-success' => $o['check']['ok'] ?? false, 'is-danger' => $o['check'] && ! $o['check']['ok']])>{{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedShieldCheck) }}</span>
                    <div><small>{{ $t('backup_check') }}</small><strong title="{{ $o['check']['text'] ?? '' }}">{{ $o['check']['text'] ?? $t('not_checked') }}</strong></div>
                </div>
                <div>
                    <span @class(['admin-kpi-strip-icon', 'is-success' => $o['remote']])>{{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedCloud) }}</span>
                    <div><small>{{ $t('remote') }}</small><strong>{{ $o['remote'] ?? $t('remote_none') }}</strong></div>
                </div>
            </div>

            {{ $this->table }}
        </div>

        <div class="admin-report-side">
            <x-filament::section :heading="$t('remote')" :description="$t('remote_help')">
                <div @class(["admin-remote-box", "is-off" => ! $o["remote"]])>
                    {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedCloud) }}
                    <div>
                        <strong>{{ $o['remote'] ?? $t('remote_none') }}</strong>
                        <p>{{ $o['remote_detail'] }}</p>
                    </div>
                </div>
                <div class="admin-side-actions">
                    @foreach ([$this->testRemoteAction, $this->connectGoogleAction, $this->disconnectGoogleAction] as $action)
                        @if ($action->isVisible())
                            {{ $action->size('sm') }}
                        @endif
                    @endforeach
                </div>
            </x-filament::section>

            <x-filament::section :heading="$t('settings')">
                <dl class="admin-summary-rows">
                    @foreach ($o['settings'] as $label => $value)
                        <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                    @endforeach
                </dl>
                <div class="admin-side-actions">{{ $this->settingsAction }}</div>
            </x-filament::section>
        </div>
    </div>

    <x-filament-actions::modals />
</x-filament-panels::page>
