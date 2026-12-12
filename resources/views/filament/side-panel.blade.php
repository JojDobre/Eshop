{{-- Bočný panel vedľa zoznamu: pridanie nového alebo úprava vybraného záznamu (HasSidePanel). --}}
@php
    /** @var \App\Filament\Concerns\HasSidePanel $page */
    $page = $getLivewire();
    $record = $page->panelRecord();
@endphp
<div
    @class(['admin-side-panel', 'is-open' => $page->panelOpen, 'is-editing' => $record !== null])
    x-on:keydown.escape.window="$wire.panelOpen && $wire.closePanel()"
>
    <div class="admin-side-panel-backdrop" wire:click="closePanel"></div>
    <form class="admin-side-panel-card" wire:submit="savePanel" wire:key="side-panel-{{ $page->panelKey ?? 'new' }}">
        <div class="admin-side-panel-head">
            <h2>{{ $page->panelHeading() }}</h2>
            @if ($page->panelHeaderView() && $record !== null)
                @include($page->panelHeaderView(), ['record' => $record])
            @endif
            <button type="button" class="admin-side-panel-close" wire:click="closePanel" aria-label="{{ __('admin.side_panel.close') }}">
                {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::XMark) }}
            </button>
        </div>

        <div class="admin-side-panel-body">
            @if ($record === null && ! $page->panelCanCreate())
                <p class="admin-side-panel-empty">{{ __('admin.side_panel.pick') }}</p>
            @else
                {{ $page->panelForm }}
            @endif
        </div>

        <div class="admin-side-panel-foot">
            @if ($page->panelFooterView() && $record !== null)
                @include($page->panelFooterView(), ['record' => $record])
            @elseif ($record === null && ! $page->panelCanCreate())
            @elseif ($record !== null)
                @if ($page->panelDeleteVisible())
                    <button
                        type="button"
                        class="admin-side-panel-delete"
                        wire:click="mountAction('delete', {}, {{ \Illuminate\Support\Js::from(['table' => true, 'recordKey' => (string) $record->getKey()]) }})"
                    >
                        {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedTrash) }}
                        <span class="admin-mobile-hidden">{{ __('admin.side_panel.delete') }}</span>
                        <span class="admin-mobile-only">{{ $page->panelDeleteLabel() }}</span>
                    </button>
                @endif
                <span class="admin-side-panel-spacer"></span>
                <x-filament::button color="gray" wire:click="closePanel" class="admin-side-panel-cancel">{{ __('admin.side_panel.cancel') }}</x-filament::button>
                <x-filament::button type="submit" wire:target="savePanel">{{ __('admin.side_panel.save') }}</x-filament::button>
            @else
                <span class="admin-side-panel-spacer"></span>
                <x-filament::button type="submit" wire:target="savePanel" :icon="\Filament\Support\Icons\Heroicon::Plus">{{ $page->panelHeading() }}</x-filament::button>
            @endif
        </div>
    </form>
</div>
