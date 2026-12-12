{{-- Stály bočný panel s jedným formulárom (napr. Príjem tovaru). Parametre: form, submit, heading, open. --}}
@php
    $page = $getLivewire();
    $openProperty = $open;
    $isOpen = (bool) $page->{$open};
@endphp
<div
    @class(['admin-side-panel', 'is-open' => $isOpen])
    @if ($isOpen) x-on:keydown.escape.window="$wire.set('{{ $openProperty }}', false)" @endif
>
    <div class="admin-side-panel-backdrop" wire:click="$set('{{ $openProperty }}', false)"></div>
    <form class="admin-side-panel-card" wire:submit="{{ $submit }}">
        <div class="admin-side-panel-head">
            <h2>{{ $heading }}</h2>
            <button type="button" class="admin-side-panel-close" wire:click="$set('{{ $openProperty }}', false)" aria-label="{{ __('admin.side_panel.close') }}">
                {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::XMark) }}
            </button>
        </div>

        <div class="admin-side-panel-body">
            {{ $page->{$form} }}
        </div>

        <div class="admin-side-panel-foot">
            <span class="admin-side-panel-spacer"></span>
            <x-filament::button type="submit" :wire:target="$submit" :icon="\Filament\Support\Icons\Heroicon::Plus">{{ $heading }}</x-filament::button>
        </div>
    </form>
</div>
