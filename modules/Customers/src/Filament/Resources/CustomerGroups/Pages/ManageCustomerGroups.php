<?php

namespace Modules\Customers\Filament\Resources\CustomerGroups\Pages;

use App\Filament\Concerns\HasSidePanel;
use App\Models\CustomerGroup;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Number;
use Modules\Customers\Filament\Resources\CustomerGroups\CustomerGroupResource;

class ManageCustomerGroups extends ManageRecords
{
    use HasSidePanel;

    protected static string $resource = CustomerGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->panelCreateAction()];
    }

    /** Na mobile kratší nadpis „Skupiny“ (F-M-SkupinyZakaznikov). */
    public function getHeading(): string|Htmlable
    {
        return new HtmlString('<span class="admin-mobile-hidden">'.e(__('customers::admin.groups.plural')).'</span>'
            .'<span class="admin-mobile-only">'.e(__('customers::admin.groups.plural_short')).'</span>');
    }

    /** Na počítači „3 skupiny · zľava a ceny…“, na tablete a mobile „3 skupiny · 1 248 zákazníkov“. */
    public function getSubheading(): string|Htmlable|null
    {
        $count = CustomerGroup::query()->count();
        $customers = CustomerGroup::query()->withCount('customers')->get()->sum('customers_count');

        return new HtmlString(e(trans_choice('customers::admin.groups.summary', $count, ['count' => $count]))
            .'<span class="admin-desktop-only"> · '.e(__('customers::admin.groups.hint')).'</span>'
            .'<span class="admin-desktop-hidden"> · '.e(trans_choice('customers::admin.groups.customers_count', $customers, ['count' => Number::format($customers)])).'</span>');
    }

    /** Nápoveda v lište zoznamu (F-SkupinyZakaznikov). */
    public function reorderHint(): string
    {
        return __('admin.list.reorder_hint');
    }

    /** Na mobile je počet nad nadpisom. */
    public function getPageClasses(): array
    {
        return [...parent::getPageClasses(), 'admin-mhead-top'];
    }

    protected function panelName(): string
    {
        return 'customer_group';
    }

    protected function panelCreateData(array $data): array
    {
        return [...$data, 'position' => (int) CustomerGroup::query()->max('position') + 1];
    }
}
