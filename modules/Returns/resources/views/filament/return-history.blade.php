{{-- Priebeh (F-Vratenie): pole na internú poznámku a riadky – prijatie, poznámky, vybavenie (najnovšie hore). --}}
@php
    /** @var \Modules\Returns\Models\ReturnRequest $request */
    $request = $getRecord();
    $format = fn ($date) => \App\Filament\Tables\AdminColumns::relativeDay($date).' '.$date->format('H:i');
    $icon = fn ($name) => \Filament\Support\generate_icon_html($name)?->toHtml();
    $entries = collect([
        ['time' => $request->created_at, 'text' => __('returns::admin.history.received'), 'meta' => __('returns::admin.history.received_meta'), 'icon' => \Filament\Support\Icons\Heroicon::OutlinedInboxArrowDown],
    ]);

    if ($request->resolved_at) {
        $entries->push(['time' => $request->resolved_at, 'text' => __('returns::admin.history.closed', ['status' => $request->status->getLabel()]), 'meta' => null, 'icon' => \Filament\Support\Icons\Heroicon::OutlinedCheckCircle]);
    }

    foreach ($request->notes()->with('user')->get() as $note) {
        $entries->push(['time' => $note->created_at, 'text' => $note->body, 'meta' => $note->user?->name, 'icon' => \Filament\Support\Icons\Heroicon::OutlinedChatBubbleLeftEllipsis, 'note' => true]);
    }

    $entries = $entries->sortByDesc(fn ($entry) => $entry['time']->getTimestamp())->values();
@endphp
<div class="admin-return-history">
    <form class="admin-return-note-form" wire:submit="addNote">
        <input type="text" wire:model="noteDraft" maxlength="5000" class="fi-input" placeholder="{{ __('returns::admin.note_placeholder') }}" aria-label="{{ __('returns::admin.note_placeholder') }}">
        <x-filament::button type="submit" color="gray" wire:target="addNote">{{ __('returns::admin.add_note') }}</x-filament::button>
    </form>
    @error('noteDraft') <p class="admin-return-note-error">{{ $message }}</p> @enderror
    <ul class="admin-return-timeline">
        @foreach ($entries as $entry)
            <li @class(['is-note' => $entry['note'] ?? false])>
                <span class="admin-return-timeline-icon">{!! $icon($entry['icon']) !!}</span>
                <span class="admin-return-timeline-text">
                    <strong>{{ $entry['text'] }}</strong>
                    @if ($entry['meta'])<small>{{ $entry['meta'] }}</small>@endif
                </span>
                <span class="admin-return-timeline-time">{{ $format($entry['time']) }}</span>
            </li>
        @endforeach
    </ul>
</div>
