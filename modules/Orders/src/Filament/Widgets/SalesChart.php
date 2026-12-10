<?php

namespace Modules\Orders\Filament\Widgets;

use App\Core\Support\CurrencyContext;
use App\Core\Support\Price;
use Filament\Widgets\Widget;
use Modules\Orders\Filament\Resources\Orders\OrderResource;
use Modules\Orders\Reports\SalesReport;

/**
 * Tržby po dňoch za 7, 30 alebo 90 dní ako jednoduchý stĺpcový graf; dnešok je zvýraznený.
 * Počet objednávok a suma dňa sú v bublinke pri stĺpci.
 */
class SalesChart extends Widget
{
    protected static ?int $sort = 3;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = ['default' => 'full', 'lg' => 5];

    protected string $view = 'orders::filament.widgets.sales-chart';

    public const PERIODS = [7, 30, 90];

    public int $days = 7;

    public static function canView(): bool
    {
        return OrderResource::canAccess();
    }

    public function setDays(int $days): void
    {
        $this->days = in_array($days, self::PERIODS, true) ? $days : 7;
    }

    /**
     * @return array{total: string, bars: list<array{label: string, title: string, height: int, today: bool}>, show_labels: bool}
     */
    public function data(): array
    {
        $currency = app(CurrencyContext::class)->current();
        $days = in_array($this->days, self::PERIODS, true) ? $this->days : 7;
        $data = app(SalesReport::class)->daily($days, $currency);
        $max = max(1, ...$data['revenue']);
        $last = count($data['dates']) - 1;

        $bars = [];

        foreach ($data['dates'] as $index => $date) {
            $revenue = $data['revenue'][$index];
            $bars[] = [
                'label' => $days === 7 ? $date->locale(app()->getLocale())->minDayName : $date->format('j. n.'),
                'title' => $date->format('j. n.').': '.Price::format($revenue, $currency).' · '.trans_choice('orders::admin.widget.orders_count', $data['orders'][$index], ['count' => $data['orders'][$index]]),
                'height' => $revenue > 0 ? max(4, (int) round($revenue / $max * 100)) : 2,
                'today' => $index === $last,
            ];
        }

        return [
            'total' => Price::format(array_sum($data['revenue']), $currency),
            'bars' => $bars,
            'show_labels' => $days === 7,
        ];
    }
}
