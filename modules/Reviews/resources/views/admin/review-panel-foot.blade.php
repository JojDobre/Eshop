{{-- Päta detailu hodnotenia: zamietnuť a zverejniť (uloží aj odpoveď obchodu). --}}
@php($approved = $record->status === \Modules\Reviews\Models\Review::APPROVED)
@if ($record->status !== \Modules\Reviews\Models\Review::REJECTED)
    <button type="button" class="admin-side-panel-delete admin-review-reject" wire:click="setReviewStatus('rejected')">
        {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedXMark) }}
        {{ __('reviews::admin.reject') }}
    </button>
@endif
<span class="admin-side-panel-spacer"></span>
@if ($approved)
    <x-filament::button type="submit" wire:target="savePanel">{{ __('admin.side_panel.save') }}</x-filament::button>
@else
    <x-filament::button :icon="\Filament\Support\Icons\Heroicon::OutlinedCheck" wire:click="setReviewStatus('approved')">{{ __('reviews::admin.approve') }}</x-filament::button>
@endif
