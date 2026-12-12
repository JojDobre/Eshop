{{-- Detail hodnotenia v bočnom paneli: hviezdičky, text, výhody a nevýhody, autor a produkt. --}}
@php
    /** @var \Modules\Reviews\Models\Review|null $review */
    $review = $getLivewire()->panelRecord();
    $t = fn (string $key, array $replace = []) => __('reviews::admin.'.$key, $replace);
@endphp
@if ($review)
    <div class="admin-review-panel">
        <div class="admin-review-panel-stars">
            <span class="admin-stars" aria-hidden="true">{{ str_repeat('★', $review->rating) }}<i>{{ str_repeat('★', 5 - $review->rating) }}</i></span>
            <span>{{ $t('of_five', ['rating' => $review->rating]) }}</span>
        </div>
        @if (filled($review->title))
            <h3>{{ $review->title }}</h3>
        @endif
        @if (filled($review->body))
            <p class="admin-review-panel-body">{{ $review->body }}</p>
        @endif
        @if (filled($review->pros))
            <p class="admin-review-panel-pro">{{ $review->pros }}</p>
        @endif
        @if (filled($review->cons))
            <p class="admin-review-panel-con">{{ $review->cons }}</p>
        @endif

        <div class="admin-review-panel-author">
            <span class="admin-avatar">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($review->author_name, 0, 1).\Illuminate\Support\Str::substr(\Illuminate\Support\Str::afterLast($review->author_name, ' '), 0, 1)) }}</span>
            <div>
                <strong>{{ $review->author_name }}</strong>
                <span>
                    {{ $review->created_at?->diffForHumans() }}
                    @if ($review->isVerified())
                        · <span class="admin-review-panel-verified">{{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::CheckBadge) }} {{ $t('verified') }}@if ($review->order) #{{ $review->order->number }}@endif</span>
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
