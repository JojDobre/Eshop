{{-- Bunka hodnotenia v zozname: hviezdičky a nadpis v jednom riadku, pod nimi začiatok textu (F-Hodnotenia). --}}
@php($record = $getRecord())
<div class="admin-review-cell">
    <div class="admin-review-cell-head">
        <span class="admin-review-stars" role="img" aria-label="{{ __('reviews::admin.of_five', ['rating' => $record->rating]) }}">
            @for ($i = 1; $i <= 5; $i++)
                <svg viewBox="0 0 24 24" class="{{ $i <= $record->rating ? 'is-on' : '' }}" aria-hidden="true"><path d="M12 2.8l2.8 5.8 6.3.9-4.6 4.4 1.1 6.3L12 17.2l-5.6 3 1.1-6.3L2.9 9.5l6.3-.9z"/></svg>
            @endfor
        </span>
        @if (filled($record->title))
            <span class="admin-review-cell-title">{{ $record->title }}</span>
        @endif
    </div>
    @php($withProduct = $record->product && $getLivewire() instanceof \Modules\Reviews\Filament\Resources\Reviews\Pages\ManageReviews)
    @if (filled($record->body) || $withProduct)
        {{-- Na tablete chýba stĺpec Produkt, názov produktu je pred textom (F-T-Hodnotenia). --}}
        <div class="admin-review-cell-body">@if ($withProduct)<span class="admin-desktop-hidden">{{ $record->product->name }}@if (filled($record->body)) · @endif</span>@endif{{ $record->body }}</div>
    @endif
</div>
