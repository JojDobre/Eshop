{{-- Päta detailu uloženej sekcie: duplikovať a upraviť bloky na stránke sekcie. --}}
<x-filament::button color="gray" :icon="\Filament\Support\Icons\Heroicon::OutlinedDocumentDuplicate" wire:click="duplicateInPanel">
    {{ __('admin.saved_blocks.duplicate') }}
</x-filament::button>
<span class="admin-side-panel-spacer"></span>
<x-filament::button tag="a" :href="\App\Filament\Resources\SavedBlocks\SavedBlockResource::getUrl('edit', ['record' => $record])" :icon="\Filament\Support\Icons\Heroicon::OutlinedPencilSquare">
    {{ __('admin.saved_blocks.edit') }}
</x-filament::button>
