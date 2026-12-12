@php
    $t = fn (string $key, array $replace = []) => __('admin.updates.'.$key, $replace);
    $icon = fn ($name) => \Filament\Support\generate_icon_html($name);
@endphp
<x-filament-panels::page>
    <div class="admin-report-layout">
        <div class="admin-backups-main">
            <x-filament::section>
                <div class="admin-update-card">
                    <span @class(['admin-update-icon', 'is-new' => $available])>{{ $icon($available ? \Filament\Support\Icons\Heroicon::OutlinedArrowPath : \Filament\Support\Icons\Heroicon::OutlinedCheckBadge) }}</span>
                    <div>
                        @if ($available)
                            <div class="admin-update-meta">
                                <span class="admin-pill admin-pill-dot is-info">{{ $t('new_version') }}</span>
                            </div>
                            <p class="admin-update-version">{{ $available['version'] }}</p>
                            <p class="admin-muted-text">{{ $t('you_have', ['version' => $version]) }}</p>
                        @else
                            <p class="admin-update-version">{{ $version }}</p>
                            <p class="admin-muted-text">{{ $t('up_to_date') }}</p>
                        @endif
                    </div>
                </div>

                @if ($available && filled($available['notes'] ?? null))
                    <div class="admin-update-notes">{!! \Illuminate\Support\Str::markdown($available['notes'], ['html_input' => 'escape', 'allow_unsafe_links' => false]) !!}</div>
                @endif

                <div class="admin-side-actions">
                    @if ($this->installAvailableAction->isVisible())
                        {{ $this->installAvailableAction }}
                    @endif
                    @if ($available && filled($available['url'] ?? null))
                        <x-filament::button color="gray" tag="a" :href="$available['url']" target="_blank" rel="noopener" :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowTopRightOnSquare">{{ $t('release_page') }}</x-filament::button>
                    @endif
                    {{ $this->checkAction->color($available ? 'gray' : 'primary') }}
                </div>
                @if ($available)
                    <p class="admin-muted-text" style="margin-top: 0.75rem; font-size: 0.75rem;">{{ $t('install_now_confirm') }}</p>
                @endif
            </x-filament::section>

            <x-filament::section :heading="$t('upload_heading')" :description="$t('upload_description')">
                <div class="admin-side-actions" style="margin-top: 0;">{{ $this->uploadAction->color('gray') }}</div>
            </x-filament::section>

            <x-filament::section :heading="__('admin.updates.how')" collapsible collapsed>
                <ol class="admin-steps">
                    @foreach (__('admin.updates.steps') as $step)
                        <li>{{ $step }}</li>
                    @endforeach
                </ol>
            </x-filament::section>
        </div>

        <div class="admin-report-side">
            <x-filament::section :heading="$t('state')">
                <ul class="admin-status-list">
                    <li @class(['is-ok' => $signed, 'is-warning' => ! $signed])>
                        <span class="admin-status-icon">{{ $icon(\Filament\Support\Icons\Heroicon::OutlinedShieldCheck) }}</span>
                        <div><strong>{{ $t('signatures') }}</strong><p class="admin-muted-text">{{ $signed ? $t('signatures_on') : $t('signatures_off') }}</p></div>
                        <span></span>
                    </li>
                    <li>
                        <span class="admin-status-icon">{{ $icon(\Filament\Support\Icons\Heroicon::OutlinedClock) }}</span>
                        <div>
                            <strong>{{ $t('last') }}</strong>
                            <p class="admin-muted-text">{{ $lastUpdate ? $t('last_value', ['from' => $lastUpdate['from'], 'to' => $lastUpdate['to'], 'date' => \Illuminate\Support\Carbon::parse($lastUpdate['updated_at'])->format('j. n. Y')]) : $t('last_none') }}</p>
                        </div>
                        <span>
                            @if ($this->rollbackAction->isVisible())
                                {{ $this->rollbackAction->label($t('rollback_short'))->color('gray')->size('sm') }}
                            @endif
                        </span>
                    </li>
                    <li>
                        <span class="admin-status-icon">{{ $icon(\Filament\Support\Icons\Heroicon::OutlinedArrowPath) }}</span>
                        <div><strong>{{ $t('auto') }}</strong><p class="admin-muted-text">{{ $autoInstall ? $t('auto_on') : $t('auto_off') }}</p></div>
                        <span></span>
                    </li>
                </ul>
            </x-filament::section>

            <x-filament::section :heading="$t('settings')">
                {{-- Prepínače sa uložia hneď po kliknutí. --}}
                <ul class="admin-toggle-rows">
                    @foreach (['updates_notify' => [$notify, 'notify'], 'updates_auto_install' => [$autoInstall, 'auto_install']] as $key => [$on, $label])
                        <li>
                            <div>
                                <strong>{{ $t($label) }}</strong>
                                <p class="admin-muted-text">{{ $t($label.'_help') }}</p>
                            </div>
                            <x-filament::toggle :state="$on ? 'true' : 'false'" wire:click="toggleSetting('{{ $key }}')" :aria-label="$t($label)" />
                        </li>
                    @endforeach
                </ul>
            </x-filament::section>
        </div>
    </div>

    <x-filament-actions::modals />
</x-filament-panels::page>
