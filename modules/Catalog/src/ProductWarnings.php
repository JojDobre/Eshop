<?php

namespace Modules\Catalog;

use App\Core\Content\ShopLocales;
use Illuminate\Database\Eloquent\Builder;
use Modules\Catalog\Models\Product;

/**
 * Upozornenia k produktu v zozname administrácie: chýbajúci preklad, sklad, fotka a kategória.
 * Každé upozornenie má text, tón (warning/danger) a kľúč odkazu na opravu.
 */
class ProductWarnings
{
    public function __construct(private readonly ShopLocales $locales, private readonly StockService $stock) {}

    /**
     * @return list<array{key: string, text: string, tone: string, fix: string}>
     */
    public function for(Product $product): array
    {
        $t = fn (string $key, array $replace = []) => __('catalog::admin.product.warnings.'.$key, $replace);
        $warnings = [];

        $missing = $this->missingLocales($product);
        if ($missing !== []) {
            $warnings[] = ['key' => 'translation', 'text' => $t('translation', ['locales' => implode(', ', $missing)]), 'tone' => 'warning', 'fix' => $t('translate')];
        }

        if ($product->track_stock) {
            $quantity = ($product->variants_count ?? 0) > 0 ? (int) $product->variants_sum_stock_quantity : (int) $product->stock_quantity;
            if ($quantity <= 0) {
                $warnings[] = ['key' => 'sold_out', 'text' => $t('sold_out'), 'tone' => 'danger', 'fix' => $t('restock')];
            } elseif ($quantity <= $this->stock->lowStockThreshold($product)) {
                $warnings[] = ['key' => 'low_stock', 'text' => $t('low_stock', ['count' => $quantity]), 'tone' => 'warning', 'fix' => $t('restock')];
            }
        }

        if (array_filter($product->images ?? [], 'is_string') === []) {
            $warnings[] = ['key' => 'image', 'text' => $t('no_image'), 'tone' => 'warning', 'fix' => $t('add_image')];
        }

        if (($product->categories_count ?? $product->categories()->count()) === 0) {
            $warnings[] = ['key' => 'category', 'text' => $t('no_category'), 'tone' => 'warning', 'fix' => $t('add_category')];
        }

        return $warnings;
    }

    /** Dopyt na produkty s aspoň jedným upozornením (preklady sa kontrolujú v PHP, sú v JSON stĺpci). */
    public function scope(Builder $query): Builder
    {
        $ids = [];
        self::withCounts(Product::query())->lazyById(500)->each(function (Product $product) use (&$ids): void {
            if ($this->for($product) !== []) {
                $ids[] = $product->getKey();
            }
        });

        return $query->whereKey($ids);
    }

    /** Doplní do dopytu údaje potrebné pre upozornenia (počty variantov a kategórií, sklad variantov). */
    public static function withCounts(Builder $query): Builder
    {
        return $query->withCount(['variants', 'categories'])->withSum('variants', 'stock_quantity');
    }

    /** @return list<string> Kódy jazykov obchodu, v ktorých chýba názov produktu. */
    private function missingLocales(Product $product): array
    {
        if (! $this->locales->isMultilingual()) {
            return [];
        }

        return collect($this->locales->enabled())
            ->reject(fn (string $locale) => filled($product->getTranslation('name', $locale, false)))
            ->map(fn (string $locale) => strtoupper($this->locales->urlCode($locale)))
            ->values()
            ->all();
    }
}
