<?php

namespace Modules\Orders\Filament\Resources\Orders\Pages;

use App\Core\Support\CurrencyContext;
use App\Core\Support\Price;
use App\Filament\Settings\SettingsLinkAction;
use App\Filament\Tables\HasListSort;
use Closure;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Modules\Orders\Filament\Pages\ManageUnpaidOrderSettings;
use Modules\Orders\Filament\Resources\Orders\OrderResource;
use Modules\Orders\Filament\Widgets\OrdersOverview;
use Modules\Orders\Models\Order;
use Modules\Orders\OrderStatus;
use Modules\Orders\PaymentStatus;

class ListOrders extends ListRecords
{
    use HasListSort;

    protected static string $resource = OrderResource::class;

    /** Triedenie tlačidlom v lište tabuľky (F-Objednavky: „Najnovšie“). */
    public static function listSorts(): array
    {
        return [
            'newest' => ['label' => __('admin.list.sort.newest'), 'column' => 'created_at', 'direction' => 'desc'],
            'oldest' => ['label' => __('admin.list.sort.oldest'), 'column' => 'created_at', 'direction' => 'asc'],
            'total' => ['label' => __('orders::admin.list.sort_total'), 'column' => 'total', 'direction' => 'desc'],
        ];
    }

    /** Stavy objednávok, ktoré ešte treba vybaviť. */
    public const TO_PROCESS = [OrderStatus::New, OrderStatus::Processing, OrderStatus::ReadyForPickup];

    /** @var array<string, int>|null */
    private ?array $counts = null;

    protected function getHeaderActions(): array
    {
        return [SettingsLinkAction::make(ManageUnpaidOrderSettings::class)];
    }

    /** Na mobile je prehľad nad nadpisom (F-M-Objednavky). */
    public function getPageClasses(): array
    {
        return [...parent::getPageClasses(), 'admin-mhead-top'];
    }

    /**
     * Prehľad pod nadpisom: koľko čaká na vybavenie a dnešné objednávky so sumou. Na mobile iba dnešné
     * objednávky (F-M-Objednavky), keď dnes žiadne nie sú, počet na vybavenie.
     */
    public function getSubheading(): string|Htmlable|null
    {
        $currency = app(CurrencyContext::class)->current();
        $today = Order::query()->counted()->whereDate('created_at', today());
        $count = $today->count();
        $toProcess = __('orders::admin.list.summary_to_process', ['count' => $this->counts()['to_process']]);
        $amount = $count > 0 ? Price::format(OrdersOverview::revenue(clone $today, $currency), $currency) : null;

        $wide = collect([
            $toProcess,
            $count > 0 ? trans_choice('orders::admin.list.summary_today', $count, ['count' => $count, 'amount' => $amount]) : null,
        ])->filter()->implode(' · ');
        $mobile = $count > 0 ? trans_choice('orders::admin.list.summary_today_mobile', $count, ['count' => $count, 'amount' => $amount]) : $toProcess;

        return new HtmlString('<span class="admin-mobile-hidden">'.e($wide).'</span><span class="admin-mobile-only">'.e($mobile).'</span>');
    }

    /**
     * Záložky podľa toho, čo s objednávkou treba urobiť (stav aj platba ostávajú vo filtroch).
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $counts = $this->counts();
        $tabs = [];

        foreach (self::tabQueries() as $key => $query) {
            if ($key === 'cancelled' && $counts[$key] === 0) {
                continue;
            }

            $tab = Tab::make(__('orders::admin.list.tabs.'.$key))->badge($counts[$key]);
            $tabs[$key] = $query === null ? $tab : $tab->modifyQueryUsing($query);
        }

        return $tabs;
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'to_process';
    }

    /** @return array<string, (Closure(Builder): Builder)|null> */
    private static function tabQueries(): array
    {
        return [
            'to_process' => fn (Builder $query) => $query->whereIn('status', self::TO_PROCESS),
            'awaiting_payment' => fn (Builder $query) => $query->where('payment_status', PaymentStatus::Unpaid)
                ->where('status', '!=', OrderStatus::Cancelled),
            'shipped' => fn (Builder $query) => $query->where('status', OrderStatus::Shipped),
            'completed' => fn (Builder $query) => $query->where('status', OrderStatus::Completed),
            'cancelled' => fn (Builder $query) => $query->where('status', OrderStatus::Cancelled),
            'all' => null,
        ];
    }

    /** @return array<string, int> */
    private function counts(): array
    {
        return $this->counts ??= collect(self::tabQueries())
            ->map(fn (?Closure $query) => ($query ? $query(Order::query()) : Order::query())->count())
            ->all();
    }
}
