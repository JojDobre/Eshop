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

    /** Text internej poznámky z poľa v „Priebeh a poznámky“. */
    public string $internalNote = '';

    /** Pridá internú poznámku z poľa v časovej osi (F-Objednavka). */
    public function addInternalNote(AddOrderNote $addNote): void
    {
        $this->validate(['internalNote' => ['required', 'string', 'max:2000']], attributes: ['internalNote' => __('orders::admin.actions.note')]);

        $user = auth()->user();
        $addNote->handle($this->order(), trim($this->internalNote), $user instanceof User ? $user : null);
        $this->internalNote = '';

        Notification::make()->success()->title(__('orders::admin.actions.note_added'))->send();
    }

    public function getTitle(): string
    {
        return __('orders::admin.label').' '.$this->order()->number;
    }

    /** @return array<string> */
    public function getPageClasses(): array
    {
        return [...parent::getPageClasses(), 'admin-mhead-top', 'admin-order-page'];
    }

    /** Nadpis s číslom objednávky a stavom ako farebná značka. */
    public function getHeading(): string|Htmlable
    {
        $order = $this->order();

        // Na mobile len číslo, stav vpravo (F-M-Objednavka).
        return new HtmlString('<span class="admin-mobile-hidden">'.e(__('orders::admin.label')).' </span>'.e('#'.$order->number)
            .' <span class="admin-heading-badge fi-badge fi-color fi-color-'.e($order->status->getColor()).' fi-text-color-700">'.e($order->status->getLabel()).'</span>');
    }

    /** Pod nadpisom: kedy prišla, koľko položiek, suma a stav platby. */
    public function getSubheading(): string|Htmlable
    {
        $order = $this->order();
        $count = $order->items->count();
        $paid = $order->isPaid();

        $when = AdminColumns::relativeDay($order->created_at).' '.$order->created_at->format('H:i');
        $wide = implode(' <span class="admin-sep">·</span> ', [
            e($when),
            e(trans_choice('orders::admin.items_count', $count, ['count' => $count])),
            '<strong>'.e(Price::format($order->total, $order->currency)).'</strong>',
            '<span class="'.($paid ? 'admin-tone-success' : 'admin-tone-warning').'">'.e($order->payment_status->getLabel()).'</span>',
        ]);

        // Na mobile nad číslom kedy a kto objednal; dole plávajúce tlačidlo späť na zoznam.
        return new HtmlString('<span class="admin-mobile-hidden">'.$wide.'</span>'
            .'<span class="admin-mobile-only">'.e($when.' · '.$order->billing_name).'</span>'
            .'<a href="'.e(OrderResource::getUrl('index')).'" class="admin-mobile-back admin-mobile-only" aria-label="'.e(__('orders::admin.flow.back')).'">'
            .\Filament\Support\generate_icon_html(Heroicon::ChevronLeft)?->toHtml().'</a>');
    }

    protected function getHeaderActions(): array
    {
        $t = fn (string $key) => __('orders::admin.actions.'.$key);

        // Poradie podľa návrhu: Ďalšie akcie, Tlačiť, Označiť ako zaplatenú a hlavný ďalší krok vpravo.
        return [
            ActionGroup::make([
                $this->changeStatusAction(),
                $this->addNoteAction(),
                $this->markUnpaidAction(),
                $this->customerPageAction(),
            ])->label(__('orders::admin.flow.more'))->icon(Heroicon::ChevronDown)->iconPosition('after')->link()->color('gray')
                ->extraAttributes(['class' => 'admin-order-more admin-mobile-hidden']),
            $this->printAction()->extraAttributes(['class' => 'admin-mobile-hidden'], merge: true),
            $this->markPaidAction()->extraAttributes(['class' => 'admin-mobile-hidden'], merge: true),
            ShipmentActions::create(fn () => $this->order())->extraAttributes(['class' => 'admin-mobile-hidden'], merge: true),
            ShipmentActions::labels(fn () => $this->order())->extraAttributes(['class' => 'admin-mobile-hidden'], merge: true),
            // Ďalší krok podľa priebehu (napr. Nová → Spracováva sa → Odoslaná → Vybavená).
            Action::make('nextStep')
                ->extraAttributes(['class' => 'admin-order-next'])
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

    /**
     * „Ďalšie akcie“ ako zoznam na konci detailu na mobile (F-M-Objednavka) namiesto tlačidiel v hlavičke.
     *
     * @return list<Action>
     */
    public function mobileMoreActions(): array
    {
        $row = fn (Action $action, string $name) => $action->name($name)->button()->outlined(false)->color('gray')
            ->extraAttributes(['class' => 'admin-action-row'], merge: true);

        return [
            $row($this->changeStatusAction(), 'changeStatusRow'),
            $row($this->printAction(), 'printSheetRow')->label(__('orders::admin.sheet.print')),
            $row($this->markPaidAction(), 'markPaidRow'),
            $row(ShipmentActions::create(fn () => $this->order()), 'createShipmentRow'),
            $row($this->addNoteAction(), 'addNoteRow'),
            $row($this->customerPageAction(), 'customerPageRow'),
            $row($this->markUnpaidAction(), 'markUnpaidRow'),
        ];
    }

    private function changeStatusAction(): Action
    {
        $t = fn (string $key) => __('orders::admin.actions.'.$key);

        return Action::make('changeStatus')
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
            });
    }

    private function addNoteAction(): Action
    {
        $t = fn (string $key) => __('orders::admin.actions.'.$key);

        return Action::make('addNote')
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
            });
    }

    private function markUnpaidAction(): Action
    {
        $t = fn (string $key) => __('orders::admin.actions.'.$key);

        return Action::make('markUnpaid')
            ->label($t('mark_unpaid'))
            ->icon(Heroicon::OutlinedXCircle)
            ->requiresConfirmation()
            ->visible(fn () => $this->order()->isPaid())
            ->action(fn (SetPaymentStatus $setPaymentStatus) => $this->setPayment($setPaymentStatus, PaymentStatus::Unpaid));
    }

    private function customerPageAction(): Action
    {
        $t = fn (string $key) => __('orders::admin.actions.'.$key);

        return Action::make('customerPage')
            ->label($t('view_customer_page'))
            ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
            ->url(fn () => $this->order()->publicUrl(), shouldOpenInNewTab: true);
    }

    private function printAction(): Action
    {
        return Action::make('printSheet')
            ->label(__('orders::admin.sheet.print_short'))
            ->tooltip(__('orders::admin.sheet.print'))
            ->icon(Heroicon::OutlinedPrinter)
            ->color('gray')->outlined()
            ->action(function (OrderSheetPdf $pdf) {
                $order = $this->order();

                return response()->streamDownload(fn () => print ($pdf->render($order)), $pdf->filename($order), ['Content-Type' => 'application/pdf']);
            });
    }

    private function markPaidAction(): Action
    {
        return Action::make('markPaid')
            ->label(__('orders::admin.actions.mark_paid'))
            ->icon(Heroicon::OutlinedBanknotes)
            ->color('gray')->outlined()
            ->requiresConfirmation()
            ->visible(fn () => ! $this->order()->isPaid())
            ->action(fn (SetPaymentStatus $setPaymentStatus) => $this->setPayment($setPaymentStatus, PaymentStatus::Paid));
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
