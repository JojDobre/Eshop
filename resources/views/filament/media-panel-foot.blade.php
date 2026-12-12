{{-- Päta detailu súboru: odstrániť, otvoriť, kopírovať adresu a uložiť názov a popis. --}}
@if ($page->panelDeleteVisible())
    <button type="button" class="admin-side-panel-delete"
        wire:click="mountAction('delete', {}, {{ \Illuminate\Support\Js::from(['table' => true, 'recordKey' => (string) $record->getKey()]) }})">
        {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedTrash) }}
        {{ __('admin.side_panel.delete') }}
    </button>
@endif
<span class="admin-side-panel-spacer"></span>
<x-filament::icon-button color="gray" tag="a" :href="$record->url()" target="_blank" :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowTopRightOnSquare" :label="__('admin.media.open')" />
<x-filament::button color="gray" :icon="\Filament\Support\Icons\Heroicon::OutlinedLink"
    x-on:click="window.navigator.clipboard.writeText({{ \Illuminate\Support\Js::from($record->url()) }}); $tooltip({{ \Illuminate\Support\Js::from(__('admin.media.copied')) }}, { timeout: 1500 })">
    {{ __('admin.media.copy_url') }}
</x-filament::button>
<x-filament::button type="submit" wire:target="savePanel">{{ __('admin.side_panel.save') }}</x-filament::button>
