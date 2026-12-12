<?php

namespace Modules\Orders\Filament\Widgets;

use App\Core\Support\CurrencyContext;
use App\Core\Support\Price;
use Brick\Money\Currency;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Builder;
use Modules\Catalog\Filament\Resources\Products\ProductResource;
use Modules\Catalog\Filament\Widgets\LowStockProducts;
use Modules\Orders\Filament\Resources\Orders\OrderResource;
use Modules\Orders\Models\Order;
use Modules\Orders\OrderStatus;
use Modules\Orders\PaymentStatus;
use Modules\Orders\Reports\SalesReport;

/**
 * Súhrn na nástenke: tržby a objednávky dnes, čo čaká na vybavenie a tovar, ktorý dochádza.
 */
class OrdersOverview extends Widget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'orders::filament.widgets.overview';

    public static function canView(): bool
    {
        return OrderResource::canAccess();
    }

    /**
     * @return list<array{key: string, label: string, value: string, note: ?string, tone: string, url: ?string}>
     */
    public function cards(): array
    {
        $currency = app(CurrencyContext::class)->current();
        $t = fn (string $key, array $replace = []) => __('orders::admin.widget.'.$key, $replace);

        $today = $this->revenue(Order::query()->counted()->whereDate('created_at', today()), $currency);
        $yesterday = $this->revenue(Order::query()->counted()->whereDate('created_at', today()->subDay()), $currency);
        $ordersToday = Order::query()->counted()->whereDate('created_at', today())->count();
        $ordersYesterday = Order::query()->counted()->whereDate('created_at', today()->subDay())->count();

        $change = $yesterday > 0 ? (int) round(($today - $yesterday) / $yesterday * 100) : null;

        $cards = [
            [
                'key' => 'revenue',
                'label' => $t('revenue_today'),
                'value' => Price::format($today, $currency),
                'note' => $change === null ? null : $t('vs_yesterday', ['change' => ($change > 0 ? '+' : '').$change]),
                'tone' => $change === null ? 'muted' : ($change >= 0 ? 'success' : 'danger'),
                'url' => null,
                'orders' => trans_choice('orders::admin.widget.orders_count', $ordersToday, ['count' => $ordersToday]),
            ],
            [
                'key' => 'orders',
                'label' => $t('orders_today'),
                'value' => (string) $ordersToday,
                'note' => $t('yesterday', ['count' => $ordersYesterday]),
                'tone' => 'muted',
                'url' => OrderResource::getUrl('index'),
            ],
        ];

        $process = $this->toProcess();
        $cards[] = [
            'key' => 'process',
            'label' => $t('to_process'),
            'value' => (string) $process['total'],
            'note' => $process['total'] > 0 ? $t('paid_unpaid', ['paid' => $process['paid'], 'unpaid' => $process['unpaid']]) : $t('all_done'),
            'tone' => $process['unpaid'] > 0 ? 'warning' : 'muted',
            'url' => OrderResource::getUrl('index', ['filters' => ['status' => ['values' => [OrderStatus::New->value]]]]),
        ];

        if (class_exists(LowStockProducts::class) && ProductResource::canAccess()) {
            $low = LowStockProducts::query()->count();
            $soldOut = LowStockProducts::query()->where('stock_quantity', '<=', 0)->count();
            $cards[] = [
                'key' => 'stock',
                'label' => $t('low_stock'),
                'value' => (string) $low,
                'unit' => trans_choice('orders::admin.widget.products_word', $low),
                'note' => $low === 0 ? $t('stock_ok') : ($soldOut > 0 ? trans_choice('orders::admin.widget.sold_out_count', $soldOut, ['count' => $soldOut]) : $t('restock_soon')),
                'tone' => $soldOut > 0 ? 'danger' : ($low > 0 ? 'warning' : 'muted'),
                'url' => ProductResource::getUrl('index', ['tab' => 'low']),
            ];
        }

        return $cards;
    }

    /**
     * Mobil podľa návrhu: tržby s krivkou za 7 dní, tri dlaždice a dve hlavné tlačidlá.
     *
     * @return array{revenue: string, change: ?string, orders: string, spark: ?string, tiles: list<array{value: int, label: string, tone: string, url: ?string}>, orders_url: string, new_product_url: ?string}
     */
    public function mobile(): array
    {
        $currency = app(CurrencyContext::class)->current();
        $cards = collect($this->cards())->keyBy('key');
        $process = self::toProcess();
        $daily = app(SalesReport::class)->daily(7, $currency)['revenue'];

        $tiles = [
            ['value' => $process['total'], 'label' => __('orders::admin.widget.tile_process'), 'tone' => 'default', 'url' => $cards['process']['url']],
            ['value' => $process['unpaid'], 'label' => __('orders::admin.widget.tile_unpaid'), 'tone' => 'warning', 'url' => $cards['process']['url']],
        ];

        if ($cards->has('stock')) {
            $tiles[] = ['value' => (int) $cards['stock']['value'], 'label' => __('orders::admin.widget.tile_low'), 'tone' => 'danger', 'url' => $cards['stock']['url']];
        }

        return [
            'revenue' => $cards['revenue']['value'],
            'change' => $cards['revenue']['note'],
            'orders' => $cards['revenue']['orders'],
            'spark' => self::sparkline($daily),
            'tiles' => $tiles,
            'orders_url' => OrderResource::getUrl('index'),
            'new_product_url' => class_exists(ProductResource::class) && ProductResource::canCreate() ? ProductResource::getUrl('create') : null,
        ];
    }

    /**
     * Body krivky (SVG 120×38) z denných tržieb; bez predaja žiadna krivka.
     *
     * @param  list<int|float>  $values
     */
    public static function sparkline(array $values): ?string
    {
        $max = max([0, ...$values]);

        if ($max <= 0 || count($values) < 2) {
            return null;
        }

        $step = 120 / (count($values) - 1);

        return collect($values)->values()
            ->map(fn (int|float $value, int $i) => round($i * $step, 1).' '.round(34 - $value / $max * 30, 1))
            ->implode(' L');
    }

    /**
     * Nové objednávky (čakajú na spracovanie): spolu, zaplatené a čakajúce na platbu.
     *
     * @return array{total: int, paid: int, unpaid: int}
     */
    public static function toProcess(): array
    {
        $query = fn () => Order::query()->where('status', OrderStatus::New);
        $total = $query()->count();
        $paid = $query()->where('payment_status', PaymentStatus::Paid)->count();

        return ['total' => $total, 'paid' => $paid, 'unpaid' => $total - $paid];
    }

    /**
     * Tržby v predvolenej mene: objednávky v iných menách sa prepočítajú kurzom z času nákupu.
     *
     * @param  Builder<Order>  $query
     */
    public static function revenue(Builder $query, string $currency): int
    {
        $digits = fn (string $code) => Currency::of($code)->getDefaultFractionDigits();

        return (int) round($query->toBase()
            ->selectRaw('currency, SUM(total / exchange_rate) as amount')
            ->groupBy('currency')
            ->get()
            ->sum(fn ($row) => (float) $row->amount * 10 ** ($digits($currency) - $digits($row->currency))));
    }
}
