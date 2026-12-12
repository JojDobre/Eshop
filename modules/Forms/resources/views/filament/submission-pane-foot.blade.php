{{-- Päta správy: odpovedať e-mailom, označiť ako neprečítané, odstrániť. --}}
@if (filled($record->email))
    <x-filament::button tag="a" :href="\Modules\Forms\Filament\Resources\Submissions\FormSubmissionResource::replyUrl($record)" :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowUturnLeft">
        {{ __('forms::admin.reply') }}
    </x-filament::button>
@endif
<x-filament::button color="gray" :icon="\Filament\Support\Icons\Heroicon::OutlinedEnvelope" wire:click="markPanelUnread">
    {{ __('forms::admin.mark_unread') }}
</x-filament::button>
<span class="admin-side-panel-spacer"></span>
@if ($page->panelDeleteVisible())
    <button type="button" class="admin-side-panel-delete"
        wire:click="mountAction('delete', {}, {{ \Illuminate\Support\Js::from(['table' => true, 'recordKey' => (string) $record->getKey()]) }})">
        {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedTrash) }}
        {{ __('admin.side_panel.delete') }}
    </button>
@endif
