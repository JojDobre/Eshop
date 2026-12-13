@php
    $steps = $this->steps();
    $done = collect($steps)->where('done', true)->count();
    $total = count($steps);
@endphp

<x-filament-widgets::widget class="admin-dash-setup">
    <x-filament::section>
        <x-slot name="heading">{{ __('admin.setup.title') }}</x-slot>
        <x-slot name="description">{{ __('admin.setup.intro') }}</x-slot>
        <x-slot name="afterHeader">
            <x-filament::link tag="button" wire:click="dismiss" color="gray" size="sm">{{ __('admin.setup.dismiss') }}</x-filament::link>
        </x-slot>

        {{-- Telefón: kompaktná karta s priebehom, kroky sa rozbalia tlačidlom (nástenka F-M-Nastenka ich nemá). --}}
        <div class="admin-setup" x-data="{ open: window.matchMedia('(min-width: 48rem)').matches }">
            <div class="admin-setup-progress" role="progressbar" aria-valuemin="0" aria-valuemax="{{ $total }}" aria-valuenow="{{ $done }}">
                <span class="admin-setup-progress-bar" style="width: {{ $total > 0 ? round($done / $total * 100) : 0 }}%"></span>
            </div>
            <p class="admin-setup-count">{{ __('admin.setup.progress', ['done' => $done, 'total' => $total]) }}</p>

            <button type="button" class="admin-setup-toggle admin-mobile-only" x-on:click="open = ! open">
                <span x-show="! open">{{ __('admin.setup.show_steps') }}</span>
                <span x-show="open" x-cloak>{{ __('admin.setup.hide_steps') }}</span>
                <x-filament::icon icon="heroicon-m-chevron-down" class="admin-setup-toggle-icon" x-bind:class="open && 'is-open'" />
            </button>

            <ol class="admin-setup-steps" x-show="open">
                @foreach ($steps as $step)
                    <li @class(['admin-setup-step', 'is-done' => $step['done']])>
                        <x-filament::icon :icon="$step['done'] ? 'heroicon-s-check-circle' : 'heroicon-o-minus-circle'" class="admin-setup-icon" />
                        <div class="admin-setup-text">
                            <span class="admin-setup-label">{{ $step['label'] }}</span>
                            @unless ($step['done'])
                                <span class="admin-setup-help">{{ $step['help'] }}</span>
                            @endunless
                        </div>
                        @if ($step['done'])
                            <span class="admin-setup-done">{{ __('admin.setup.done') }}</span>
                        @elseif ($step['url'])
                            <x-filament::button tag="a" :href="$step['url']" size="sm" color="gray" :target="str_starts_with($step['url'], url('/admin')) ? null : '_blank'">{{ $step['action'] }}</x-filament::button>
                        @endif
                    </li>
                @endforeach
            </ol>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
