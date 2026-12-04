<?php

namespace Modules\Catalog\Models;

use App\Models\Market;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/**
 * Vlastná cena produktu (alebo variantu) na trhu. Platí iba v mene trhu – po zmene meny trhu
 * sa nepoužije, kým ju obchodník nezadá znova.
 *
 * @property int $id
 * @property int $market_id
 * @property int $product_id
 * @property int|null $product_variant_id
 * @property string $currency
 * @property int $amount
 * @property int|null $compare_at_amount
 */
class MarketPrice extends Model
{
    protected $guarded = [];

    protected static function booted(): void
    {
        // Zmena ceny produktu na trhu sa zapíše do histórie cien (najnižšia cena za 30 dní).
        static::saved(function (MarketPrice $price): void {
            if ($price->product_variant_id === null && ($price->wasRecentlyCreated || $price->wasChanged(['amount', 'currency']))) {
                DB::table('product_price_history')->insert([
                    'product_id' => $price->product_id,
                    'currency' => $price->currency,
                    'market_id' => $price->market_id,
                    'amount' => $price->amount,
                    'recorded_at' => now(),
                ]);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'compare_at_amount' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Market, $this>
     */
    public function market(): BelongsTo
    {
        return $this->belongsTo(Market::class);
    }

    /**
     * @return BelongsTo<ProductVariant, $this>
     */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }
}
