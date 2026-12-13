{{-- Karta hodnotenia na mobile: hviezdičky, stav a čas, nadpis, text, produkt a overený nákup (F-M-Hodnotenia). --}}
@php
    $record = $getRecord();
    $tone = match ($record->status) {
        \Modules\Reviews\Models\Review::APPROVED => 'success',
        \Modules\Reviews\Models\Review::REJECTED => 'gray',
        default => 'warning',
    };
@endphp
<div class="admin-review-card">
    <div class="admin-review-card-head">
        <span class="admin-review-stars" role="img" aria-label="{{ __('reviews::admin.of_five', ['rating' => $record->rating]) }}">
            @for ($i = 1; $i <= 5; $i++)
                <svg viewBox="0 0 24 24" class="{{ $i <= $record->rating ? 'is-on' : '' }}" aria-hidden="true"><path d="M12 2.8l2.8 5.8 6.3.9-4.6 4.4 1.1 6.3L12 17.2l-5.6 3 1.1-6.3L2.9 9.5l6.3-.9z"/></svg>
            @endfor
        </span>
        <span class="admin-pill is-{{ $tone }}">{{ __('reviews::admin.statuses.'.$record->status) }}</span>
        <span class="admin-review-card-time">{{ $record->created_at ? \App\Filament\Tables\AdminColumns::relativeTime($record->created_at) : '' }}</span>
    </div>
    @if (filled($record->title))
        <div class="admin-review-card-title">{{ $record->title }}</div>
    @endif
    @if (filled($record->body))
        <div class="admin-review-card-body">{{ $record->body }}</div>
    @endif
    <div class="admin-review-card-foot">
        @if ($record->product)
            {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedCube) }}
            <span class="admin-review-card-product">{{ $record->product->name }}</span>
        @endif
        @if ($record->isVerified())
            <span class="admin-review-card-verified">{{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedCheckCircle) }}{{ __('reviews::admin.verified_short') }}</span>
        @endif
    </div>
</div>
