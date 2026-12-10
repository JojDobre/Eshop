{{-- Živý náhľad štítka na karte produktu (číta neuložené hodnoty formulára). --}}
@php
    $path = $getStatePath();
@endphp
<div class="admin-preview" x-data="{ path: @js($path) }">
    <div class="admin-preview-card">
        <div class="admin-preview-image">
            <span
                class="admin-tag"
                x-bind:style="{ background: $wire.get(path + '.color') || '#4F46E5', color: $wire.get(path + '.text_color') || '#ffffff' }"
                x-text="$wire.get(path + '.name') || @js(__('catalog::admin.product_labels.preview_name'))"
            ></span>
            {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedPhoto) }}
        </div>
        <p class="admin-preview-title">{{ __('catalog::admin.product_labels.preview_product') }}</p>
        <p class="admin-preview-price">{{ __('catalog::admin.product_labels.preview_price') }}</p>
    </div>
</div>
