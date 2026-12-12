<?php

namespace Modules\Orders\Filament\Resources\Orders\Pages;

use App\Core\Support\Price;
use App\Filament\Tables\AdminColumns;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Modules\Orders\Actions\AddOrderNote;
use Modules\Orders\Actions\ChangeOrderStatus;
use Modules\Orders\Actions\SetPaymentStatus;
use Modules\Orders\CheckoutException;
use Modules\Orders\Filament\Resources\Orders\OrderResource;
use Modules\Orders\Filament\ShipmentActions;
use Modules\Orders\Models\Order;
use Modules\Orders\OrderFlow;
use Modules\Orders\OrderSheetPdf;
use Modules\Orders\OrderStatus;
use Modules\Orders\PaymentStatus;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    public function getTitle(): string
    {
        return __('orders::admin.label').' '.$this->order()->number;
    }

    /** Nadpis s číslom objednávky a stavom ako farebná značka. */
    public function getHeading(): string|Htmlable
    {
        $order = $this->order();

        return new HtmlString(e(__('orders::admin.label').' #'.$order->number)
            .' <span class="admin-heading-badge fi-badge fi-color fi-color-'.e($order->status->getColor()).' fi-text-color-700">'.e($order->status->getLabel()).'</span>');
    }

    /** Pod nadpisom: kedy prišla, koľko položiek, suma a stav platby. */
    public function getSubheading(): string|Htmlable
    {
        $order = $this->order();
        $count = $order->items->count();
        $paid = $order->isPaid();

        return new HtmlString(implode(' <span class="admin-sep">·</span> ', [
            e(AdminColumns::relativeDay($order->created_at).' '.$order->created_at->format('H:i')),
            e(trans_choice('orders::admin.items_count', $count, ['count' => $count])),
            '<strong>'.e(Price::format($order->total, $order->currency)).'</strong>',
            '<span class="'.($paid ? 'admin-tone-success' : 'admin-tone-warning').'">'.e($order->payment_status->getLabel()).'</span>',
        ]));
    }

    protected function getHeaderActions(): array
    {
        $t = fn (string $key) => __('orders::admin.actions.'.$key);

        // Poradie podľa návrhu: Ďalšie akcie, Tlačiť, Označiť ako zaplatenú a hlavný ďalší krok vpravo.
        return [
            ActionGroup::make([
                Action::make('changeStatus')
                    ->label($t('change_status'))
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->schema([
                        Select::make('status')->label($t('new_status'))
                            ->options(OrderStatus::class)
                            ->default(fn () => $this->order()->status)
                            ->required()
                            ->native(false),
                        Toggle::make('notify')->label($t('notify_customer'))->helperText($t('notify_customer_help'))->default(true),
                    ])
                    ->action(function (array $data, ChangeOrderStatus $change) use ($t): void {
                        try {
                            $change->handle(
                                $this->order(),
                                OrderStatus::from($data['status'] instanceof OrderStatus ? $data['status']->value : $data['status']),
                                $this->user(),
                                (bool) ($data['notify'] ?? true),
                            );
                        } catch (CheckoutException $e) {
                            Notification::make()->danger()->title($e->getMessage())->send();

                            return;
                        }

                        Notification::make()->success()->title($t('status_changed'))->send();
                        $this->refreshOrder();
                    }),
                Action::make('addNote')
                    ->label($t('add_note'))
                    ->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)
                    ->color('gray')
                    ->schema([
                        Textarea::make('note')->label($t('note'))->helperText($t('note_help'))->required()->maxLength(2000)->rows(4),
                    ])
                    ->action(function (array $data, AddOrderNote $addNote) use ($t): void {
                        $addNote->handle($this->order(), $data['note'], $this->user());
                        Notification::make()->success()->title($t('note_added'))->send();
                        $this->refreshOrder();
                    }),
                Action::make('markUnpaid')
                    ->label($t('mark_unpaid'))
                    ->icon(Heroicon::OutlinedXCircle)
                    ->requiresConfirmation()
                    ->visible(fn () => $this->order()->isPaid())
                    ->action(fn (SetPaymentStatus $setPaymentStatus) => $this->setPayment($setPaymentStatus, PaymentStatus::Unpaid)),
                Action::make('customerPage')
                    ->label($t('view_customer_page'))
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn () => $this->order()->publicUrl(), shouldOpenInNewTab: true),
            ])->label(__('orders::admin.flow.more'))->icon(Heroicon::ChevronDown)->iconPosition('after')->link()->color('gray'),
            Action::make('printSheet')
                ->label(__('orders::admin.sheet.print_short'))
                ->tooltip(__('orders::admin.sheet.print'))
                ->icon(Heroicon::OutlinedPrinter)
                ->color('gray')->outlined()
                ->action(function (OrderSheetPdf $pdf) {
                    $order = $this->order();

                    return response()->streamDownload(fn () => print ($pdf->render($order)), $pdf->filename($order), ['Content-Type' => 'application/pdf']);
                }),
            Action::make('markPaid')
                ->label($t('mark_paid'))
                ->icon(Heroicon::OutlinedBanknotes)
                ->color('gray')->outlined()
                ->requiresConfirmation()
                ->visible(fn () => ! $this->order()->isPaid())
                ->action(fn (SetPaymentStatus $setPaymentStatus) => $this->setPayment($setPaymentStatus, PaymentStatus::Paid)),
            ShipmentActions::create(fn () => $this->order()),
            ShipmentActions::labels(fn () => $this->order()),
            // Ďalší krok podľa priebehu (napr. Nová → Spracováva sa → Odoslaná → Vybavená).
            Action::make('nextStep')
                ->label(fn () => __('orders::admin.flow.next', ['status' => OrderFlow::next($this->order())?->getLabel()]))
                ->icon(Heroicon::OutlinedArrowRightCircle)
                ->visible(fn () => OrderFlow::next($this->order()) !== null)
                ->modalHeading(fn () => __('orders::admin.flow.next', ['status' => OrderFlow::next($this->order())?->getLabel()]))
                ->modalDescription(fn () => __('orders::admin.flow.next_confirm', ['status' => OrderFlow::next($this->order())?->getLabel()]))
                ->schema([Toggle::make('notify')->label($t('notify_customer'))->helperText($t('notify_customer_help'))->default(true)])
                ->action(function (array $data, ChangeOrderStatus $change) use ($t): void {
                    $next = OrderFlow::next($this->order());

                    if ($next === null) {
                        return;
                    }

                    try {
                        $change->handle($this->order(), $next, $this->user(), (bool) ($data['notify'] ?? true));
                    } catch (CheckoutException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();

                        return;
                    }

                    Notification::make()->success()->title($t('status_changed'))->send();
                    $this->refreshOrder();
                }),
        ];
    }

    private function setPayment(SetPaymentStatus $action, PaymentStatus $status): void
    {
        $action->handle($this->order(), $status, $this->user());
        Notification::make()->success()->title(__('orders::admin.actions.payment_changed'))->send();
        $this->refreshOrder();
    }

    private function order(): Order
    {
        /** @var Order $order */
        $order = $this->getRecord();

        return $order;
    }

    private function user(): ?User
    {
        $user = auth()->user();

        return $user instanceof User ? $user : null;
    }

    private function refreshOrder(): void
    {
        $this->record = $this->order()->fresh(['items.order', 'history.user']);

        // Detail objednávky sa vykreslí znova s novými údajmi (stav, platba, história).
        $this->cachedSchemas = [];
    }
}
