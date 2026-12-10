{{-- Produkty v kategórii (záložka „Produkty“ v detaile kategórie). --}}
@php($productUrl = fn ($product) => \Modules\Catalog\Filament\Resources\Products\ProductResource::getUrl('edit', ['record' => $product]))
@if ($products->isEmpty())
    <p class="admin-muted-text">{{ __('catalog::admin.category.no_products_warning') }}</p>
@else
    <ul class="admin-link-list">
        @foreach ($products as $product)
            <li>
                <a href="{{ $productUrl($product) }}">
                    <img src="{{ $product->images[0] ?? null ? \Illuminate\Support\Facades\Storage::disk('public')->url($product->images[0]) : \Modules\Catalog\Filament\Resources\Products\ProductResource::PLACEHOLDER_IMAGE }}" alt="">
                    <span>{{ $product->name }}</span>
                    @unless ($product->is_visible)
                        <span class="admin-chip">{{ __('catalog::admin.product.hidden_badge') }}</span>
                    @endunless
                </a>
            </li>
        @endforeach
    </ul>
@endif
