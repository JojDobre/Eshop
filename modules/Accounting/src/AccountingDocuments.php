<?php

namespace Modules\Accounting;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Modules\Invoices\InvoiceType;
use Modules\Invoices\Models\Invoice;
use Modules\Orders\Models\Order;

/**
 * Doklady za obdobie pre účtovný export: faktúry, dobropisy a objednávky, ich počty a súčty.
 */
class AccountingDocuments
{
    /** Druh dokladu v exporte => typ faktúry (objednávky nie sú faktúry). */
    public const INVOICE_TYPES = ['invoices' => InvoiceType::Invoice, 'credit_notes' => InvoiceType::CreditNote];

    /**
     * @param  list<string>  $documents  invoices, credit_notes
     * @return Collection<int, Invoice>
     */
    public function invoices(Carbon $from, Carbon $to, array $documents): Collection
    {
        $types = array_values(array_intersect_key(self::INVOICE_TYPES, array_flip($documents)));

        return $types === [] ? new Collection : $this->invoiceQuery($from, $to)->with('relatedInvoice')->whereIn('type', $types)
            ->orderBy('issued_at')->orderBy('id')->get();
    }

    /** @return Collection<int, Order> */
    public function orders(Carbon $from, Carbon $to): Collection
    {
        return $this->orderQuery($from, $to)->with('items')->orderBy('id')->get();
    }

    /**
     * Počty a súčty dokladov v období (pre súhrn pred stiahnutím). Súčty sú v mene dokladov.
     *
     * @return array{invoices: array{count: int, total: int}, credit_notes: array{count: int, total: int}, orders: array{count: int, total: int}, currency: ?string}
     */
    public function summary(Carbon $from, Carbon $to): array
    {
        $summary = ['currency' => $this->invoiceQuery($from, $to)->value('currency')];

        foreach (self::INVOICE_TYPES as $key => $type) {
            $query = $this->invoiceQuery($from, $to)->where('type', $type);
            $summary[$key] = ['count' => (clone $query)->count(), 'total' => (int) $query->sum('total')];
        }

        $summary['orders'] = ['count' => $this->orderQuery($from, $to)->count(), 'total' => 0];

        return $summary;
    }

    /** @return Builder<Invoice> */
    private function invoiceQuery(Carbon $from, Carbon $to): Builder
    {
        return Invoice::query()->whereDate('issued_at', '>=', $from->toDateString())->whereDate('issued_at', '<=', $to->toDateString());
    }

    /** @return Builder<Order> */
    private function orderQuery(Carbon $from, Carbon $to): Builder
    {
        return Order::query()->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()]);
    }
}
