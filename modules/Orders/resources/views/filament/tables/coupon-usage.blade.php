{{-- Počet použití kupónu; pri limite aj pruh čerpania. --}}
@php
    $coupon = $getRecord();
    $limit = $coupon->usage_limit;
    $ratio = $limit ? min(1, $coupon->used_count / max(1, $limit)) : null;
@endphp
<div class="admin-usage">
    <span @class(['admin-tone-muted' => $coupon->used_count === 0])>
        {{ $limit ? $coupon->used_count.' / '.$limit : __('orders::admin.coupons.times', ['count' => $coupon->used_count]) }}
    </span>
    @if ($ratio !== null)
        <span class="admin-meter {{ $ratio >= 0.9 ? 'is-warning' : '' }}"><i style="width: {{ round($ratio * 100) }}%"></i></span>
    @endif
</div>
