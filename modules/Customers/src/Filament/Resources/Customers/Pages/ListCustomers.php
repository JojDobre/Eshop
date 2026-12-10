<?php

namespace Modules\Customers\Filament\Resources\Customers\Pages;

use App\Models\CustomerGroup;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Modules\Customers\CustomerSettings;
use Modules\Customers\Filament\Resources\Customers\CustomerResource;
use Modules\Customers\Models\Customer;

class ListCustomers extends ListRecords
{
    protected static string $resource = CustomerResource::class;

    /** Prehľad: počet zákazníkov a nových za tento mesiac. */
    public function getSubheading(): ?string
    {
        $total = Customer::query()->count();
        $new = Customer::query()->where('created_at', '>=', now()->startOfMonth())->count();

        return collect([
            trans_choice('customers::admin.summary', $total, ['count' => $total]),
            $new > 0 ? __('customers::admin.summary_new', ['count' => $new]) : null,
        ])->filter()->implode(' · ');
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
