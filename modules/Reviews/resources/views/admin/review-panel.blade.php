{{-- Detail hodnotenia v bočnom paneli: hviezdičky, text, výhody a nevýhody, autor a produkt. --}}
@php
    /** @var \Modules\Reviews\Models\Review|null $review */
    $review = $getLivewire()->panelRecord();
    $t = fn (string $key, array $replace = []) => __('reviews::admin.'.$key, $replace);
@endphp
@if ($review)
    <div class="admin-review-panel">
        <div class="admin-review-panel-stars">
            <span class="admin-review-stars" aria-hidden="true">
                @for ($i = 1; $i <= 5; $i++)
                    <svg viewBox="0 0 24 24" class="{{ $i <= $review->rating ? 'is-on' : '' }}"><path d="M12 2.8l2.8 5.8 6.3.9-4.6 4.4 1.1 6.3L12 17.2l-5.6 3 1.1-6.3L2.9 9.5l6.3-.9z"/></svg>
                @endfor
            </span>
            <span>{{ $t('of_five', ['rating' => $review->rating]) }}</span>
        </div>
        @if (filled($review->title))
            <h3>{{ $review->title }}</h3>
        @endif
        @if (filled($review->body))
            <p class="admin-review-panel-body">{{ $review->body }}</p>
        @endif
        @if (filled($review->pros) || filled($review->cons))
            <div class="admin-review-panel-proscons">
                @if (filled($review->pros))
                    <p class="admin-review-panel-pro"><b aria-hidden="true">+</b><span>{{ $review->pros }}</span></p>
                @endif
                @if (filled($review->cons))
                    <p class="admin-review-panel-con"><b aria-hidden="true">−</b><span>{{ $review->cons }}</span></p>
                @endif
            </div>
        @endif

        <div class="admin-review-panel-author">
            <span class="admin-avatar">{{ \App\Filament\Tables\AdminColumns::initials($review->author_name) }}</span>
            <div>
                <strong>{{ $review->author_name }}</strong>
                <span class="admin-review-panel-meta">
                    {{ $review->created_at ? \App\Filament\Tables\AdminColumns::relativeTime($review->created_at) : '' }}
                    @if ($review->isVerified())
                        <span aria-hidden="true">·</span>
                        <span class="admin-review-panel-verified">{{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedCheckCircle) }}{{ $t('verified') }}</span>
                        @if ($review->order)<span>#{{ $review->order->number }}</span>@endif
                    @endif
                </span>
            </div>
        </div>

        @if ($review->product)
            <a class="admin-review-panel-product" href="{{ \Modules\Catalog\Filament\Resources\Products\ProductResource::getUrl('edit', ['record' => $review->product]) }}">
                <span class="admin-review-panel-thumb">{{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedPhoto) }}</span>
                <span>
                    <strong>{{ $review->product->name }}</strong>
                    @if ($review->product->reviews_count)
                        <small>{{ $t('product_average', ['avg' => number_format((float) $review->product->rating_average, 1, ',', '')]) }} · {{ trans_choice('reviews::admin.product_count', $review->product->reviews_count, ['count' => $review->product->reviews_count]) }}</small>
                    @endif
                </span>
                {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::ChevronRight) }}
            </a>
        @endif
    </div>
@endif
