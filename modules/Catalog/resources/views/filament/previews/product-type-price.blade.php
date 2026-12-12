{{-- Úprava typu produktu (F-TypyProduktov): ako sa cena zobrazí v obchode pri ukážkovom produkte. --}}
@php
    $currency = app(\App\Core\Support\Currencies::class)->default();
    $t = fn (string $key, array $replace = []) => __('catalog::admin.product_type.'.$key, $replace);
    // Ukážka: 12,90 za balenie 2,25 jednotky = 5,73 za jednotku.
    $line = match (true) {
        $unit !== 'pcs' => \App\Core\Support\Price::format(573, $currency).' / 1 '.$t('units.'.$unit),
        ! $shipping => $t('preview_no_shipping'),
        default => $t('preview_plain'),
    };
@endphp
<div class="admin-pt-preview">
    <div>
        <strong>{{ \App\Core\Support\Price::format(1290, $currency) }}</strong>
        <span>{{ $line }}</span>
    </div>
    <span class="admin-pt-preview-btn" aria-hidden="true">{{ $t('preview_add_to_cart') }}</span>
</div>
