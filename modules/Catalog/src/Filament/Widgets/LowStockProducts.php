<?php

namespace Modules\Catalog\Filament\Widgets;

use App\Settings\CatalogSettings;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Builder;
use Modules\Catalog\Filament\Resources\Products\ProductResource;
use Modules\Catalog\Models\Product;
use Throwable;

/**
 * Dochádza na sklade: viditeľné produkty so sledovaným skladom na hranici upozornenia alebo vypredané.
 */
class LowStockProducts extends Widget
{
    protected static ?int $sort = 4;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = ['default' => 'full', 'lg' => 7];

    protected string $view = 'catalog::filament.widgets.low-stock';

    public const LIMIT = 5;

    public static function canView(): bool
    {
        return ProductResource::canAccess();
    }

    /**
     * Produkty, ktoré dochádzajú (vlastná hranica produktu alebo hranica z nastavení katalógu).
     *
     * @return Builder<Product>
     */
    public static function query(): Builder
    {
        try {
            $default = app(CatalogSettings::class)->low_stock_threshold;
        } catch (Throwable) {
            $default = 3;
        }

        return Product::query()
            ->where('track_stock', true)
            ->where('is_visible', true)
            ->whereRaw('stock_quantity <= COALESCE(low_stock_threshold, ?)', [$default]);
    }

    /**
     * @return array{count: int, rows: list<array{name: string, sku: ?string, image: ?string, quantity: int, url: string}>, url: string}
     */
    public function data(): array
    {
        return [
            'count' => self::query()->count(),
            'rows' => self::query()->orderBy('stock_quantity')->orderBy('id')->limit(self::LIMIT)->get()->map(fn (Product $product) => [
                'name' => $product->name,
                'sku' => $product->sku,
                'image' => $product->mainImageUrl(),
                'quantity' => (int) $product->stock_quantity,
                'url' => ProductResource::getUrl('edit', ['record' => $product]),
            ])->all(),
            'url' => ProductResource::getUrl('index', ['tab' => 'low']),
        ];
    }
}
