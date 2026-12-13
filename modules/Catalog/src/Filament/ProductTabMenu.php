<?php

namespace Modules\Catalog\Filament;

use App\Core\Content\ShopLocales;
use App\Core\Support\CurrencyContext;
use App\Core\Support\Price;
use Modules\Catalog\CustomFields\CustomField;
use Modules\Catalog\Models\Product;
use Modules\Catalog\StockService;

/**
 * Mobilný prehľad sekcií produktu (F-M-Produkt): každá záložka s krátkym súhrnom, čo v nej je.
 * Súhrn s tónom „warning“ sa zobrazí oranžovo s výstražnou ikonou.
 */
final class ProductTabMenu
{
    /**
     * @return array<string, array{summary: ?string, warning: bool}>
     */
    public static function summaries(Product $product, ?object $livewire = null): array
    {
        $t = fn (string $key, array $replace = []) => __('catalog::admin.product.menu.'.$key, $replace);
        $join = fn (array $parts) => implode(' · ', array_values(array_filter($parts, fn ($part) => $part !== null && $part !== '')));
        $currency = app(CurrencyContext::class)->current();

        $images = count(array_filter($product->images ?? [], 'is_string'));
        $basic = [__('catalog::admin.product.name'), $images > 0 ? trans_choice('catalog::admin.product.menu.photos', $images, ['count' => $images]) : null];
        if (trim(strip_tags((string) $product->description)) !== '') {
            $basic[] = mb_strtolower(__('catalog::admin.product.description'));
        }

        $variants = $product->variants()->count();
        $options = $product->options()->pluck('name')->map(fn ($name) => mb_strtolower((string) $name))->implode(', ');

        $price = $product->priceIn($currency);
        $stock = $variants > 0 ? (int) $product->variants()->sum('stock_quantity') : (int) $product->stock_quantity;

        $categories = $product->categories()->pluck('name')->map(fn ($name) => (string) $name)->implode(', ');
        $labels = $product->labels()->count();

        $fields = CustomField::query()->forEntity(CustomField::PRODUCT)->count();
        $filled = $product->customFieldValues()->count();

        $missing = $livewire !== null && method_exists($livewire, 'translationTabState')
            ? collect($livewire->translationTabState())->where('missing', true)->pluck('label')->map(fn ($label) => mb_strtolower((string) $label))->all()
            : [];

        return [
            'basic' => ['summary' => implode(', ', array_filter($basic)), 'warning' => false],
            'variants' => ['summary' => $variants > 0 ? $join([trans_choice('catalog::admin.product.variants_count', $variants, ['count' => $variants]), $options]) : $t('no_variants'), 'warning' => false],
            'prices' => ['summary' => $join([
                $price === null ? null : ($variants > 0 ? __('catalog::admin.product.from_price', ['price' => Price::format($price, $currency)]) : Price::format($price, $currency)),
                $t('vat', ['rate' => rtrim(rtrim(number_format($product->vatRate(), 2, ',', ''), '0'), ',')]),
            ]), 'warning' => false],
            'stock' => ['summary' => $product->track_stock
                ? $join([__('catalog::admin.product.in_stock', ['count' => $stock]), $t('alert_at', ['count' => app(StockService::class)->lowStockThreshold($product)])])
                : $t('not_tracked'), 'warning' => false],
            'organize' => ['summary' => $join([$categories !== '' ? $categories : $t('no_category'), $labels > 0 ? trans_choice('catalog::admin.product.menu.labels', $labels, ['count' => $labels]) : null]), 'warning' => $categories === ''],
            'parameters' => ['summary' => $t('filled', ['filled' => min($filled, $fields), 'total' => $fields]), 'warning' => false],
            'codes' => blank($product->ean)
                ? ['summary' => $t('no_ean'), 'warning' => true]
                : ['summary' => $join([$product->sku, $product->ean]), 'warning' => false],
            'safety' => ['summary' => $product->manufacturer?->name ?? $t('no_manufacturer'), 'warning' => false],
            'seo' => ['summary' => '/'.$product->slug, 'warning' => false],
            'translations' => $missing !== []
                ? ['summary' => $t('missing', ['locales' => implode(', ', $missing)]), 'warning' => true]
                : ['summary' => app(ShopLocales::class)->isMultilingual() ? $t('translated') : null, 'warning' => false],
            'more' => ['summary' => match (true) {
                $product->is_digital && $product->is_bundle => $t('digital_bundle'),
                (bool) $product->is_digital => $t('digital'),
                (bool) $product->is_bundle => $t('bundle'),
                default => $t('regular'),
            }, 'warning' => false],
        ];
    }
}
