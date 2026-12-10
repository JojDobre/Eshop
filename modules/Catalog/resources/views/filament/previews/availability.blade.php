{{-- Živý náhľad stavu dostupnosti pri cene produktu (číta neuložené hodnoty formulára). --}}
<div class="admin-preview" x-data="{ path: @js($getStatePath()) }">
    <div class="admin-preview-buy">
        <div>
            <p class="admin-preview-price">{{ __('catalog::admin.product_labels.preview_price') }}</p>
            <p class="admin-dot-text" x-bind:style="{ color: $wire.get(path + '.color') || '#16A34A' }"
               x-text="$wire.get(path + '.name') || @js(__('catalog::admin.availability.preview_name'))"></p>
        </div>
        <span class="admin-preview-cart" x-bind:class="{ 'is-disabled': ! $wire.get(path + '.is_purchasable') }">{{ __('catalog::admin.availability.preview_cart') }}</span>
    </div>
</div>
