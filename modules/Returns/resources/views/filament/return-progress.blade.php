{{-- Priebeh žiadosti: prijatá → v riešení → uznaná alebo zamietnutá → vybavená. --}}
@php
    use Modules\Returns\ReturnStatus;

    /** @var \Modules\Returns\Models\ReturnRequest $request */
    $request = $getRecord();
    $format = fn ($date) => \App\Filament\Tables\AdminColumns::relativeDay($date).' '.$date->format('H:i');
    $rejected = $request->status === ReturnStatus::Rejected;
    $decision = match ($request->status) {
        ReturnStatus::Accepted, ReturnStatus::Completed => ReturnStatus::Accepted->getLabel(),
        ReturnStatus::Rejected => ReturnStatus::Rejected->getLabel(),
        default => __('returns::admin.flow.decision'),
    };
    $steps = [
        ['label' => __('returns::admin.flow.received'), 'note' => $format($request->created_at)],
        ['label' => __('returns::admin.flow.in_progress'), 'note' => null],
        ['label' => $decision, 'note' => $rejected && $request->resolved_at ? $format($request->resolved_at) : null],
    ];
    // Zamietnutá žiadosť sa už nevybavuje, priebeh končí rozhodnutím.
    if (! $rejected) {
        $steps[] = ['label' => __('returns::admin.flow.completed'), 'note' => $request->resolved_at ? $format($request->resolved_at) : null];
    }
    $current = match ($request->status) {
        ReturnStatus::New => 0,
        ReturnStatus::InProgress => 1,
        ReturnStatus::Accepted => 2,
        ReturnStatus::Rejected => 2,
        ReturnStatus::Completed => 3,
    };
    $last = count($steps) - 1;
@endphp
{{-- Mobil (F-M-Vratenie): pruhy bez popisov, pod nimi „Krok 2 z 4“ a lehota. --}}
<div class="admin-progress-compact admin-mobile-only">
    <div class="admin-progress-compact-bars">
        @foreach ($steps as $index => $step)
            <span @class(['is-done' => $index < $current || ($index === $current && $index === $last), 'is-current' => $index === $current && $index !== $last])></span>
        @endforeach
    </div>
    <div class="admin-progress-compact-text">
        <span>{{ __('returns::admin.flow.step', ['current' => $current + 1, 'total' => count($steps)]) }}</span>
        @unless ($request->status->isClosed())
            <span @class(['admin-tone-danger' => $request->daysLeft() <= 3, 'admin-tone-success' => $request->daysLeft() > 14])><strong>{{ __('returns::admin.flow.deadline', ['date' => $request->deadline_at->format('j. n.'), 'days' => trans_choice('returns::admin.days_count', max(0, $request->daysLeft()), ['count' => max(0, $request->daysLeft())])]) }}</strong></span>
        @endunless
    </div>
</div>
<ol class="admin-progress admin-mobile-hidden" aria-label="{{ __('returns::admin.flow.label') }}">
    @foreach ($steps as $index => $step)
        <li @class(['is-done' => $index < $current || ($index === $current && $index === $last), 'is-current' => $index === $current && $index !== $last])>
            <span class="admin-progress-bar"></span>
            <span class="admin-progress-label">{{ $step['label'] }}</span>
            @if ($step['note'])
                <span class="admin-progress-note">{{ $step['note'] }}</span>
            @endif
        </li>
    @endforeach
</ol>
