{{-- Použitie presmerovania v bočnom paneli: koľkokrát a kedy naposledy. --}}
@php
    /** @var \App\Models\Redirect $redirect */
    $redirect = $getRecord();
@endphp
<div class="admin-mini-stats">
    <div>
        <span>{{ __('admin.redirects.hits') }}</span>
        <strong>{{ \Illuminate\Support\Number::format($redirect->hits) }}×</strong>
    </div>
    <div>
        <span>{{ __('admin.redirects.last_hit') }}</span>
        <strong>{{ $redirect->last_hit_at ? \App\Filament\Tables\AdminColumns::relativeDay($redirect->last_hit_at).($redirect->last_hit_at->isToday() ? ' '.$redirect->last_hit_at->format('H:i') : '') : __('admin.redirects.never') }}</strong>
    </div>
</div>
