<?php

namespace Modules\Customers\Filament\Resources\Customers\Pages;

use App\Filament\Settings\SettingsLinkAction;
use App\Filament\Tables\HasListSort;
use App\Models\CustomerGroup;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Number;
use Modules\Customers\CustomerSettings;
use Modules\Customers\Filament\Resources\CustomerGroups\CustomerGroupResource;
use Modules\Customers\Filament\Resources\Customers\CustomerResource;
use Modules\Customers\Models\Customer;
use Modules\Transfer\Filament\Pages\DataExport;

class ListCustomers extends ListRecords
{
    use HasListSort;

    protected static string $resource = CustomerResource::class;

    /** Triedenie tlačidlom v lište tabuľky (F-Zakaznici: „Najnovší“). */
    public static function listSorts(): array
    {
        return [
            'newest' => ['label' => __('customers::admin.sort.newest'), 'column' => 'created_at', 'direction' => 'desc'],
            'oldest' => ['label' => __('customers::admin.sort.oldest'), 'column' => 'created_at', 'direction' => 'asc'],
            'spent' => ['label' => __('customers::admin.sort.spent'), 'column' => 'orders_sum_total', 'direction' => 'desc'],
            'name' => ['label' => __('customers::admin.sort.name'), 'column' => 'name', 'direction' => 'asc'],
        ];
    }

    /** Tlačidlo „Nastavenia“ s odkazmi na skupiny zákazníkov a export (F-Zakaznici). */
    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                Action::make('customerGroups')->label(__('customers::admin.groups.plural'))->icon(Heroicon::OutlinedUserGroup)
                    ->url(fn () => CustomerGroupResource::getUrl())
                    ->visible(fn () => CustomerGroupResource::canAccess()),
                Action::make('exportCustomers')->label(__('customers::admin.export'))->icon(Heroicon::OutlinedArrowDownTray)
                    ->url(fn () => SettingsLinkAction::available(DataExport::class) ? DataExport::getUrl() : null)
                    ->visible(fn () => class_exists(DataExport::class) && SettingsLinkAction::available(DataExport::class)),
            ])->label(__('admin.settings_hub.settings_link'))->icon(Heroicon::OutlinedCog6Tooth)
                ->button()->color('gray')->extraAttributes(['class' => 'admin-settings-menu']),
        ];
    }

    /** Na mobile je prehľad nad nadpisom (F-M-Zakaznici). */
    public function getPageClasses(): array
    {
        return [...parent::getPageClasses(), 'admin-mhead-top'];
    }

    /** Prehľad: počet zákazníkov a nových za tento mesiac; na mobile iba noví (F-M-Zakaznici). */
    public function getSubheading(): string|Htmlable|null
    {
        $total = Customer::query()->count();
        $new = Customer::query()->where('created_at', '>=', now()->startOfMonth())->count();
        $all = trans_choice('customers::admin.summary', $total, ['count' => Number::format($total)]);
        $newText = $new > 0 ? __('customers::admin.summary_new', ['count' => $new]) : null;

        return new HtmlString('<span class="admin-mobile-hidden">'.e(collect([$all, $newText])->filter()->implode(' · ')).'</span>'
            .'<span class="admin-mobile-only">'.e($newText ?? $all).'</span>');
    }

    /**
     * Záložky: všetci, skupiny zákazníkov (ak sú zapnuté), bez objednávky, zablokovaní.
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $tabs = ['all' => Tab::make(__('customers::admin.tabs.all'))->badge(Customer::query()->count())];

        if (CustomerSettings::groupsEnabled()) {
            foreach (CustomerGroup::query()->where('is_default', false)->orderBy('position')->get() as $group) {
                $tabs['group-'.$group->id] = Tab::make($group->name)
                    ->badge(Customer::query()->where('customer_group_id', $group->id)->count())
                    ->modifyQueryUsing(fn (Builder $query) => $query->where('customer_group_id', $group->id));
            }
        }

        $tabs['no_orders'] = Tab::make(__('customers::admin.tabs.no_orders'))
            ->badge(Customer::query()->whereDoesntHave('orders')->count())
            ->modifyQueryUsing(fn (Builder $query) => $query->whereDoesntHave('orders'));

        $blocked = Customer::query()->where('is_blocked', true)->count();
        if ($blocked > 0) {
            $tabs['blocked'] = Tab::make(__('customers::admin.tabs.blocked'))->badge($blocked)
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_blocked', true));
        }

        return $tabs;
    }
}
