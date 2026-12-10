<?php

namespace Modules\Orders\Filament\Widgets;

use App\Core\Support\Price;
use Filament\Widgets\Widget;
use Illuminate\Support\Carbon;
use Modules\Orders\Filament\Pages\ManageUnpaidOrderSettings;
use Modules\Orders\Filament\Resources\Orders\OrderResource;
use Modules\Orders\Models\Order;
use Modules\Orders\OrderStatus;
use Modules\Orders\PaymentStatus;

/**
 * Objednávky na vybavenie (nové): najnovšie hore, so stavom platby, dopravou a sumou.
 * Pri nezaplatených prevodoch ukáže, či už odišla pripomienka platby.
 */
class OrdersToProcess extends Widget
{
    protected static ?int $sort = 2;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = ['default' => 'full', 'lg' => 7];

    protected string $view = 'orders::filament.widgets.orders-to-process';

    public const LIMIT = 5;

    public static function canView(): bool
    {
        return OrderResource::canAccess();
    }

    /**
     * @return array{summary: array{total: int, paid: int, unpaid: int}, rows: list<array{number: string, customer: string, initials: string, when: string, details: string, paid: bool, reminded: bool, total: string, url: string}>, url: string, settings_url: ?string}
     */
    public function data(): array
    {
        $orders = Order::query()->where('status', OrderStatus::New)->latest()->limit(self::LIMIT)->get();

        return [
            'summary' => OrdersOverview::toProcess(),
            'rows' => $orders->map(fn (Order $order) => [
                'number' => $order->number,
                'customer' => $order->billing_name,
                'initials' => self::initials($order->billing_name),
                'when' => self::when($order->created_at),
                'details' => collect([$order->shipping_method_name, $order->payment_method_name])->filter()->implode(' · '),
                'paid' => $order->payment_status === PaymentStatus::Paid,
                'reminded' => $order->payment_reminded_at !== null,
                'total' => Price::format($order->total, $order->currency),
                'url' => OrderResource::getUrl('view', ['record' => $order]),
            ])->all(),
            'url' => OrderResource::getUrl('index', ['filters' => ['status' => ['values' => [OrderStatus::New->value]]]]),
            'settings_url' => ManageUnpaidOrderSettings::canAccess() ? ManageUnpaidOrderSettings::getUrl() : null,
        ];
    }

    /** „dnes 10:42“, „včera 18:03“, inak „8. 12. 11:05“. */
    public static function when(Carbon $date): string
    {
        $time = $date->format('H:i');

        return match (true) {
            $date->isToday() => __('orders::admin.dashboard.today_at', ['time' => $time]),
            $date->isYesterday() => __('orders::admin.dashboard.yesterday_at', ['time' => $time]),
            default => $date->format('j. n.').' '.$time,
        };
    }

    public static function initials(?string $name): string
    {
        $parts = preg_split('/\s+/u', trim((string) $name)) ?: [];

        return mb_strtoupper(collect($parts)->filter()->take(2)->map(fn (string $part) => mb_substr($part, 0, 1))->implode(''));
    }
}
