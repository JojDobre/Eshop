<?php

namespace Modules\Invoices\Filament\Resources\Invoices\Pages;

use App\Filament\Concerns\HasSidePanel;
use App\Filament\Settings\SettingsLinkAction;
use App\Settings\InvoiceSettings;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Modules\Invoices\Filament\Pages\ManageInvoiceSettings;
use Modules\Invoices\Filament\Resources\Invoices\InvoiceResource;
use Modules\Invoices\InvoiceType;
use Modules\Invoices\Models\Invoice;

class ListInvoices extends ListRecords
{
    use HasSidePanel;

    protected static string $resource = InvoiceResource::class;

    protected function panelName(): string
    {
        return 'invoice';
    }

    public function panelCanCreate(): bool
    {
        return false;
    }

    /** Náhľad dokladu namiesto formulára (doklady sa neupravujú). */
    protected function panelSchema(Schema $schema): Schema
    {
        return $schema->components([View::make('invoices::filament.panel-preview')]);
    }

    public function panelHeading(): string|Htmlable
    {
        $invoice = $this->panelRecord();

        return $invoice instanceof Invoice
            ? new HtmlString(e($invoice->type->getLabel()).' <span class="admin-doc-number">'.e($invoice->number).'</span>')
            : '';
    }

    public function panelFooterView(): ?string
    {
        return 'invoices::filament.panel-foot';
    }

    protected function getHeaderActions(): array
    {
        return [SettingsLinkAction::make(ManageInvoiceSettings::class)];
    }

    /** Prehľad: faktúry tohto mesiaca so súčtom a či sa vystavujú automaticky. */
    public function getSubheading(): ?string
    {
        $month = Invoice::query()->where('type', InvoiceType::Invoice)->where('issued_at', '>=', now()->startOfMonth());
        $count = (clone $month)->count();
        $auto = (bool) rescue(fn () => app(InvoiceSettings::class)->issue_invoice_when_paid, false, false);

        return collect([
            trans_choice('invoices::admin.summary', $count, [
                'count' => $count,
                'total' => format_price((int) (clone $month)->sum('total')),
            ]),
            __($auto ? 'invoices::admin.summary_auto' : 'invoices::admin.summary_manual'),
        ])->implode(' · ');
    }

    /** @return array<string, Tab> */
    public function getTabs(): array
    {
        $tab = fn (InvoiceType $type, string $label) => Tab::make($label)
            ->badge(Invoice::query()->where('type', $type)->count())
            ->modifyQueryUsing(fn (Builder $query) => $query->where('type', $type));

        return [
            'all' => Tab::make(__('invoices::admin.tabs.all'))->badge(Invoice::query()->count()),
            'invoice' => $tab(InvoiceType::Invoice, __('invoices::admin.tabs.invoice')),
            'proforma' => $tab(InvoiceType::Proforma, __('invoices::admin.tabs.proforma')),
            'credit_note' => $tab(InvoiceType::CreditNote, __('invoices::admin.tabs.credit_note')),
        ];
    }
}
