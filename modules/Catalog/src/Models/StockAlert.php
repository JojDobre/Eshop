<?php

namespace Modules\Catalog\Models;

use App\Models\Market;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Strážny pes: žiadosť zákazníka o upozornenie, keď bude tovar skladom.
 *
 * @property int $id
 * @property int $product_id
 * @property int|null $product_variant_id
 * @property string $email
 * @property string $locale
 * @property int|null $market_id
 * @property string $token
 * @property Carbon|null $notified_at
 * @property Carbon $created_at
 */
class StockAlert extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'notified_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<StockAlert>  $query
     */
    public function scopePending(Builder $query): void
    {
        $query->whereNull('notified_at');
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<ProductVariant, $this>
     */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    /**
     * @return BelongsTo<Market, $this>
     */
    public function market(): BelongsTo
    {
        return $this->belongsTo(Market::class);
    }
}
