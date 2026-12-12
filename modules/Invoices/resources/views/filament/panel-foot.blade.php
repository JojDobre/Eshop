{{-- Päta náhľadu dokladu: poslať e-mailom a stiahnuť PDF. --}}
<x-filament::button color="gray" :icon="\Filament\Support\Icons\Heroicon::OutlinedEnvelope"
    wire:click="mountAction('send', {}, {{ \Illuminate\Support\Js::from(['table' => true, 'recordKey' => (string) $record->getKey()]) }})">
    {{ __('invoices::admin.send') }}
</x-filament::button>
<span class="admin-side-panel-spacer"></span>
<x-filament::button tag="a" :href="route('invoices.admin', $record)" target="_blank" :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowDownTray">
    {{ __('invoices::admin.download') }}
</x-filament::button>
