<?php

namespace Modules\Catalog;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\Models\Product;
use Modules\Catalog\Models\ProductVariant;

/**
 * Duplikovanie produktu zo zoznamu („…“ → Duplikovať).
 *
 * Kópia je skrytá, bez kódu (SKU) a so stavom skladu 0; prevezme texty, obrázky, ceny, zaradenie,
 * parametre, štítky, doplnky a varianty. Súbory na stiahnutie sa nekopírujú (patria k jednému produktu).
 */
class ProductDuplicator
{
    public function duplicate(Product $product): Product
    {
        // Záznam zo zoznamu nesie aj vypočítané stĺpce (počty, súčty), preto sa načíta znova.
        $product = Product::query()->with(['options.values', 'variants.values'])->findOrFail($product->getKey());

        return DB::transaction(function () use ($product): Product {

            $copy = $product->replicate(['search_text']);
            $copy->setTranslations('name', collect($product->getTranslations('name'))
                ->map(fn (?string $name, string $locale) => __('catalog::admin.product.duplicate_name', ['name' => $name], $locale))
                ->all());
            $copy->setTranslations('slug', collect($product->getTranslations('slug'))
                ->map(fn (?string $slug, string $locale) => $this->uniqueSlug((string) $slug, $locale))
                ->all());
            $copy->sku = null;
            $copy->is_visible = false;
            $copy->stock_quantity = 0;
            $copy->save();

            foreach (['categories', 'labels', 'hiddenMarkets', 'addons', 'blogPosts'] as $relation) {
                if (method_exists($product, $relation)) {
                    $copy->{$relation}()->sync($product->{$relation}()->pluck($product->{$relation}()->getRelated()->getQualifiedKeyName())->all());
                }
            }

            // Varianty: najprv voľby a ich hodnoty, potom varianty s väzbou na nové hodnoty.
            $values = [];

            foreach ($product->options as $option) {
                $newOption = $this->copyRow($option, ['product_id' => $copy->getKey()]);

                foreach ($option->values as $value) {
                    $values[$value->getKey()] = $this->copyRow($value, ['product_option_id' => $newOption->getKey()])->getKey();
                }
            }

            $variants = [];

            foreach ($product->variants as $variant) {
                /** @var ProductVariant $newVariant */
                $newVariant = $this->copyRow($variant, ['product_id' => $copy->getKey(), 'sku' => null, 'stock_quantity' => 0]);
                $newVariant->values()->sync($variant->values->map(fn (Model $value) => $values[$value->getKey()] ?? null)->filter()->values()->all());
                $variants[$variant->getKey()] = $newVariant->getKey();
            }

            // Ceny (aj ceny variantov), ceny na trhoch a pre skupiny, množstevné zľavy, parametre a položky balíčka.
            $relations = [
                $product->hasMany($product->prices()->getRelated()::class),
                $product->allMarketPrices(),
                $product->allGroupPrices(),
                $product->quantityDiscounts(),
                $product->customFieldValues(),
                $product->bundleItems(),
            ];

            foreach ($relations as $relation) {
                $relation->get()->each(function (Model $row) use ($relation, $copy, $variants): void {
                    $attributes = [$relation->getForeignKeyName() => $copy->getKey()];

                    if ($row->getAttribute('product_variant_id') !== null) {
                        $attributes['product_variant_id'] = $variants[$row->getAttribute('product_variant_id')] ?? null;
                    }

                    $this->copyRow($row, $attributes);
                });
            }

            return $copy;
        });
    }

    /** @param  array<string, mixed>  $attributes */
    private function copyRow(Model $row, array $attributes): Model
    {
        $copy = $row->replicate();
        $copy->forceFill($attributes)->save();

        return $copy;
    }

    private function uniqueSlug(string $slug, string $locale): string
    {
        $base = $slug.'-'.str(__('catalog::admin.product.duplicate_name', ['name' => ''], $locale))->slug();

        for ($candidate = $base, $i = 2; Product::query()->where("slug->{$locale}", $candidate)->exists(); $i++) {
            $candidate = $base.'-'.$i;
        }

        return $candidate;
    }
}
