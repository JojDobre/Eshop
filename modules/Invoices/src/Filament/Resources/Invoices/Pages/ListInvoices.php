<?php

namespace Modules\Invoices\Filament\Resources\Invoices\Pages;

use App\Filament\Concerns\HasSidePanel;
use App\Filament\Settings\SettingsLinkAction;
use App\Filament\Tables\HasListSort;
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
    use HasListSort;
    use HasSidePanel;

    /** Triedenie tlačidlom v lište tabuľky (F-Doklady: „Najnovšie“). */
    public static function listSorts(): array
    {
        return [
            'newest' => ['label' => __('admin.list.sort.newest'), 'column' => 'id', 'direction' => 'desc'],
            'oldest' => ['label' => __('admin.list.sort.oldest'), 'column' => 'id', 'direction' => 'asc'],
            'total' => ['label' => __('invoices::admin.sort_total'), 'column' => 'total', 'direction' => 'desc'],
        ];
    }

    public function getPageClasses(): array
    {
        return [...parent::getPageClasses(), 'admin-mhead-top'];
    }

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
    public function getSubheading(): string|Htmlable|null
    {
        $month = Invoice::query()->where('type', InvoiceType::Invoice)->where('issued_at', '>=', now()->startOfMonth());
        $count = (clone $month)->count();
        $auto = (bool) rescue(fn () => app(InvoiceSettings::class)->issue_invoice_when_paid, false, false);

        $replace = ['count' => $count, 'total' => format_price((int) (clone $month)->sum('total'))];
        $wide = trans_choice('invoices::admin.summary', $count, $replace)
            .' · '.__($auto ? 'invoices::admin.summary_auto' : 'invoices::admin.summary_manual');

        // Na mobile iba počet a súčet („Tento mesiac 64 faktúr · 4 812,30 €“).
        return new HtmlString('<span class="admin-mobile-hidden">'.e($wide).'</span>'
            .'<span class="admin-mobile-only">'.e(trans_choice('invoices::admin.summary_mobile', $count, $replace)).'</span>');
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
