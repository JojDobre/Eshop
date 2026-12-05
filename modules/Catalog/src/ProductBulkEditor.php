<?php

namespace Modules\Catalog;

use Illuminate\Support\Facades\DB;
use Modules\Catalog\Models\Product;
use Modules\Catalog\Models\ProductPrice;
use Modules\Catalog\Models\StockMovement;

/**
 * Rýchle úpravy produktov zo zoznamu: cena a sklad jedného produktu, hromadná zmena cien
 * o percentá a zaradenie do kategórií.
 */
class ProductBulkEditor
{
    public function __construct(private readonly StockService $stock) {}

    /**
     * Cena v jednej mene a sklad (rozdiel sa zapíše do histórie skladu ako ručná úprava).
     * Sklad sa nemení pri produktoch s variantmi a pri skladoch so šaržami (tam sa mení príjmom).
     */
    public function quickUpdate(Product $product, string $currency, int $price, ?int $compareAt, ?int $stock): void
    {
        DB::transaction(function () use ($product, $currency, $price, $compareAt, $stock): void {
            $product->setPrice($currency, $price, $compareAt);

            if ($stock !== null && $this->canEditStock($product)) {
                $locked = Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();
                $this->stock->adjust($locked, $stock - (int) $locked->stock_quantity, StockMovement::MANUAL);
            }
        });
    }

    public function canEditStock(Product $product): bool
    {
        return $product->track_stock && ! $product->hasVariants() && ! app(StockLots::class)->enabled();
    }

    /**
     * Zmení všetky zadané ceny produktov (aj variantov a v ďalších menách) o percentá.
     * Ceny prepočítané kurzom sa upravia samé. Pri zľave sa môže pôvodná cena ponechať ako prečiarknutá.
     *
     * @param  iterable<Product>  $products
     * @return int počet upravených cien
     */
    public function changePrices(iterable $products, float $percent, bool $keepAsCompareAt = false): int
    {
        $factor = 1 + $percent / 100;
        $changed = 0;

        DB::transaction(function () use ($products, $factor, $keepAsCompareAt, &$changed): void {
            foreach ($products as $product) {
                foreach (ProductPrice::query()->where('product_id', $product->id)->get() as $row) {
                    $amount = max(0, (int) round($row->amount * $factor));
                    $compareAt = $keepAsCompareAt && $amount < $row->amount ? max($row->amount, (int) $row->compare_at_amount) : $row->compare_at_amount;

                    if ($row->product_variant_id === null) {
                        // Cez produkt, aby sa zmena zapísala do histórie cien (najnižšia cena za 30 dní).
                        $product->setPrice($row->currency, $amount, $compareAt);
                    } else {
                        $row->update(['amount' => $amount, 'compare_at_amount' => $compareAt]);
                    }

                    $changed++;
                }
            }
        });

        return $changed;
    }

    /**
     * @param  iterable<Product>  $products
     * @param  list<int>  $categoryIds
     */
    public function assignCategories(iterable $products, array $categoryIds, bool $replace): void
    {
        DB::transaction(function () use ($products, $categoryIds, $replace): void {
            foreach ($products as $product) {
                $replace ? $product->categories()->sync($categoryIds) : $product->categories()->syncWithoutDetaching($categoryIds);
            }
        });
    }
}
