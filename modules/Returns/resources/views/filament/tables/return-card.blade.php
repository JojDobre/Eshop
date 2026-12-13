{{-- Karta žiadosti na telefóne (F-M-Vratenia): zákazník a typ, číslo · dôvod, stav a lehota. --}}
@php
    /** @var \Modules\Returns\Models\ReturnRequest $request */
    $request = $getRecord();
    $closed = $request->status->isClosed();
    $days = $closed ? null : $request->daysLeft();
    $deadlineTone = match (true) {
        $days === null => null,
        $days <= 3 => 'is-danger',
        $days <= 14 => 'is-warning',
        default => null,
    };
@endphp
<span class="admin-return-card">
    <span class="admin-return-card-top">
        <strong>{{ $request->order?->billing_name }}</strong>
        <span class="admin-pill is-{{ \Modules\Returns\Filament\Resources\ReturnRequests\ReturnRequestResource::typeTone($request->type) }} is-plain">{{ __('returns::admin.types_short.'.$request->type->value) }}</span>
    </span>
    <span class="admin-return-card-meta">{{ $request->number }}@if (filled($request->reason)) · {{ \Illuminate\Support\Str::limit((string) $request->reason, 60) }}@endif</span>
    <span class="admin-return-card-foot">
        <x-filament::badge :color="$request->status->getColor()" class="admin-dot-badge">{{ $request->status->getLabel() }}</x-filament::badge>
        @if ($days !== null)
            <span @class(['admin-return-card-deadline', $deadlineTone])>{{ __('returns::admin.deadline_short', ['date' => $request->deadline_at->format('j. n.')]) }} {{ trans_choice('returns::admin.days_left_short', $days, ['count' => $days]) }}</span>
        @endif
    </span>
</span>
