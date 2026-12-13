@php
    $groups = $this->menuGroups();
    $icon = fn ($name) => \Filament\Support\generate_icon_html($name);
@endphp
<x-filament-panels::page>
    <div class="admin-report-layout">
        <div class="admin-backups-main">
            <div class="admin-notice is-info admin-mobile-hidden">{{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedInformationCircle) }}<p>{{ __('admin.admin_menu.notice') }}</p></div>

            <div class="admin-menu-groups">
                @foreach ($groups as $hash => $group)
                    @php $hidden = $data['hidden'][$hash] ?? []; @endphp
                    <section class="admin-menu-group" x-data="{ open: @js($loop->index < 2 || count($hidden) > 0) }">
                        <header x-on:click="open = ! open">
                            {{ $icon($group['icon']) }}
                            <strong>{{ $group['label'] }}</strong>
                            @if (count($hidden))
                                <span class="admin-chip">{{ trans_choice('admin.admin_menu.hidden_count', count($hidden), ['count' => count($hidden)]) }}</span>
                            @endif
                            <span class="admin-menu-group-chevron" x-bind:class="open && 'is-open'">{{ $icon(\Filament\Support\Icons\Heroicon::ChevronDown) }}</span>
                        </header>
                        <ul x-show="open">
                            @foreach ($group['items'] as $key => $label)
                                @php $isHidden = in_array($key, $hidden, true); @endphp
                                <li @class(['is-hidden' => $isHidden])>
                                    <span>{{ $label }}</span>
                                    <button type="button" wire:click="toggleItem('{{ $hash }}', '{{ $key }}')" title="{{ __($isHidden ? 'admin.admin_menu.show' : 'admin.admin_menu.hide') }}">
                                        {{ $icon($isHidden ? \Filament\Support\Icons\Heroicon::OutlinedEyeSlash : \Filament\Support\Icons\Heroicon::OutlinedEye) }}
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endforeach
            </div>
        </div>

        <div class="admin-report-side">
            <x-filament::section :heading="__('admin.admin_menu.preview')" :description="__('admin.admin_menu.preview_help')">
                <ul class="admin-menu-preview">
                    @foreach ($groups as $hash => $group)
                        @php $visible = array_diff_key($group['items'], array_flip($data['hidden'][$hash] ?? [])); @endphp
                        <li>
                            <div>{{ $icon($group['icon']) }} <span>{{ $group['label'] }}</span></div>
                            @if ($loop->first)
                                <ul>
                                    @foreach ($visible as $label)
                                        <li>{{ \Illuminate\Support\Str::afterLast($label, ' → ') }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </x-filament::section>
        </div>
    </div>
</x-filament-panels::page>
