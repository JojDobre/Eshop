{{-- Zákonná lehota: koľko dní zostáva, dátum a ako veľmi sa míňa. --}}
@php
    /** @var \Modules\Returns\Models\ReturnRequest $request */
    $request = $getRecord();
    $left = $request->daysLeft();
    $total = $request->type->deadlineDays();
    $used = max(0, min(100, (int) round(($total - $left) / $total * 100)));
    $tone = $left <= 3 ? 'danger' : ($left <= 14 ? 'warning' : 'success');
@endphp
<div class="admin-deadline is-{{ $tone }}">
    <span class="admin-deadline-days">
        <strong>{{ max($left, 0) }}</strong>
        <span>{{ trans_choice('returns::admin.days_unit', max($left, 0)) }}</span>
    </span>
    <span class="admin-deadline-text">
        <strong>{{ __('returns::admin.resolve_by', ['date' => $request->deadline_at->format('j. n. Y')]) }}</strong>
        <span>{{ $request->isOverdue() ? trans_choice('returns::admin.days_left', -1) : __('returns::admin.deadline_help.'.$request->type->value) }}</span>
    </span>
    <span class="admin-deadline-bar"><span style="width: {{ $used }}%"></span></span>
</div>
