<?php

namespace Modules\Invoices;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Mail;
use Modules\Invoices\Mail\InvoiceMail;
use Modules\Invoices\Models\Invoice;

/**
 * Odošle doklad zákazníkovi e-mailom a zapíše čas odoslania.
 */
final class SendInvoice
{
    public function __invoke(Invoice $invoice): void
    {
        Mail::to($invoice->customer['email'], $invoice->customer['name'])->locale($invoice->locale)->send(new InvoiceMail($invoice));
        $invoice->update(['sent_at' => now()]);
    }

    /** Akcia administrácie s potvrdením a hláškou o výsledku (zoznam dokladov aj detail objednávky). */
    public static function action(): Action
    {
        return Action::make('send')->label(__('invoices::admin.send'))
            ->icon(Heroicon::OutlinedEnvelope)->color('gray')
            ->requiresConfirmation()
            ->modalDescription(fn (Invoice $record) => __('invoices::admin.send_confirm', ['email' => $record->customer['email']]))
            ->visible(fn (Invoice $record) => filled($record->customer['email'] ?? null))
            ->action(function (Invoice $record): void {
                try {
                    app(self::class)($record);
                } catch (\Throwable $e) {
                    Notification::make()->danger()->title(__('invoices::admin.send_failed'))->body($e->getMessage())->send();

                    return;
                }

                Notification::make()->success()->title(__('invoices::admin.sent', ['email' => $record->customer['email']]))->send();
            });
    }
}
