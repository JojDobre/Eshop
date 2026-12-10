{{-- Priebeh: kedy bola žiadosť prijatá a vybavená, vystavený dobropis a interná poznámka. --}}
@php
    /** @var \Modules\Returns\Models\ReturnRequest $request */
    $request = $getRecord();
    $format = fn ($date) => \App\Filament\Tables\AdminColumns::relativeDay($date).' '.$date->format('H:i');
    $entries = array_filter([
        ['time' => $request->created_at, 'text' => __('returns::admin.history.received')],
        $request->resolved_at ? ['time' => $request->resolved_at, 'text' => __('returns::admin.history.closed', ['status' => $request->status->getLabel()])] : null,
    ]);
@endphp
<div class="admin-return-history">
    <ul class="admin-return-timeline">
        @foreach ($entries as $entry)
            <li>
                <strong>{{ $entry['text'] }}</strong>
                <span>{{ $format($entry['time']) }}</span>
            </li>
        @endforeach
    </ul>
    <div class="admin-return-note">
        <span>{{ __('returns::admin.admin_note') }}</span>
        @if (filled($request->admin_note))
            <p>{{ $request->admin_note }}</p>
        @else
            <p class="is-empty">{{ __('returns::admin.admin_note_empty') }}</p>
        @endif
    </div>
</div>
