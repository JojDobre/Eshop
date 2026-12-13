<?php

namespace Modules\Orders\Filament\Resources\Coupons\Pages;

use App\Core\Support\CurrencyContext;
use App\Core\Support\Price;
use App\Filament\Concerns\HasSidePanel;
use App\Filament\Tables\HasListSort;
use Closure;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Modules\Orders\Filament\Resources\Coupons\CouponResource;
use Modules\Orders\Models\Coupon;
use Modules\Orders\Models\Order;

class ManageCoupons extends ManageRecords
{
    use HasListSort;
    use HasSidePanel;

    /** Triedenie tlačidlom v lište tabuľky (F-Kupony: „Najnovšie“). */
    public static function listSorts(): array
    {
        return [
            'newest' => ['label' => __('admin.list.sort.newest'), 'column' => 'created_at', 'direction' => 'desc'],
            'oldest' => ['label' => __('admin.list.sort.oldest'), 'column' => 'created_at', 'direction' => 'asc'],
        ];
    }

    protected static string $resource = CouponResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->panelCreateAction()];
    }

    /** Na mobile kratší nadpis „Kupóny“ (F-M-Kupony). */
    public function getHeading(): string|Htmlable
    {
        return new HtmlString('<span class="admin-mobile-hidden">'.e(__('orders::admin.coupons.plural')).'</span>'
            .'<span class="admin-mobile-only">'.e(__('orders::admin.coupons.plural_short')).'</span>');
    }

    public function getPageClasses(): array
    {
        return [...parent::getPageClasses(), 'admin-mhead-top'];
    }

    /** Prehľad: počet aktívnych kupónov a použitie za tento mesiac so súčtom zliav; na mobile iba počet použití. */
    public function getSubheading(): string|Htmlable|null
    {
        $month = Order::query()->counted()->whereNotNull('coupon_code')->where('created_at', '>=', now()->startOfMonth());
        $uses = (clone $month)->count();
        $currency = app(CurrencyContext::class)->current();
        $active = self::tabQueries()['active'](Coupon::query())->count();
        $activeText = trans_choice('orders::admin.coupons.summary_active', $active, ['count' => $active]);

        $wide = collect([
            $activeText,
            $uses > 0 ? __('orders::admin.coupons.summary_month', [
                'count' => $uses,
                'amount' => Price::format((int) (clone $month)->where('currency', $currency)->sum('discount'), $currency),
            ]) : null,
        ])->filter()->implode(' · ');
        $mobile = $uses > 0 ? __('orders::admin.coupons.summary_month_mobile', ['count' => $uses]) : $activeText;

        return new HtmlString('<span class="admin-mobile-hidden">'.e($wide).'</span><span class="admin-mobile-only">'.e($mobile).'</span>');
    }

    /** @return array<string, Tab> */
    public function getTabs(): array
    {
        $tabs = [];

        foreach (self::tabQueries() as $key => $query) {
            $tab = Tab::make(__('orders::admin.coupons.tabs.'.$key))
                ->badge(($query ? $query(Coupon::query()) : Coupon::query())->count());
            $tabs[$key] = $query ? $tab->modifyQueryUsing($query) : $tab;
        }

        return $tabs;
    }

    /** @return array<string, (Closure(Builder): Builder)|null> */
    private static function tabQueries(): array
    {
        return [
            'active' => fn (Builder $query) => $query->where('is_active', true)
                ->where(fn (Builder $q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
                ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now())),
            'scheduled' => fn (Builder $query) => $query->where('is_active', true)->where('starts_at', '>', now()),
            'ended' => fn (Builder $query) => $query->where(fn (Builder $q) => $q->where('is_active', false)->orWhere('ends_at', '<=', now())),
            'all' => null,
        ];
    }

    protected function panelName(): string
    {
        return 'coupon';
    }
}
