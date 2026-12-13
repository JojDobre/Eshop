<?php

namespace Modules\Returns\Filament\Resources\ReturnRequests\Pages;

use App\Filament\Forms\MoneyInput;
use App\Filament\Tables\AdminColumns;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Modules\Invoices\IssueInvoice;
use Modules\Orders\Filament\Resources\Orders\OrderResource;
use Modules\Returns\Actions\AddReturnNote;
use Modules\Returns\Actions\ChangeReturnStatus;
use Modules\Returns\ComplaintResolution;
use Modules\Returns\Filament\Resources\ReturnRequests\ReturnRequestResource;
use Modules\Returns\Models\ReturnRequest;
use Modules\Returns\ReturnOutcome;
use Modules\Returns\ReturnProtocol;
use Modules\Returns\ReturnStatus;
use Modules\Returns\ReturnType;

/**
 * @property ReturnRequest $record
 */
class ViewReturnRequest extends ViewRecord
{
    protected static string $resource = ReturnRequestResource::class;

    /** Rozhodnutie zadávané priamo v karte Riešenie (výsledok, suma, odpoveď zákazníkovi). */
    public array $decision = [];

    /** Nová interná poznámka v karte Priebeh. */
    public string $noteDraft = '';

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $this->decision = [
            'outcome' => $this->suggestedOutcome()->value,
            'refund_amount' => $this->record->refund_amount,
            'resolution' => '',
        ];
    }

    /** Pridá poznámku z poľa v karte Priebeh. */
    public function addNote(AddReturnNote $notes): void
    {
        $this->validate(['noteDraft' => ['required', 'string', 'max:5000']], attributes: ['noteDraft' => __('returns::admin.note_placeholder')]);
        $notes->handle($this->record, $this->noteDraft, auth()->id());
        $this->noteDraft = '';
    }

    /**
     * Možnosti riešenia v karte (bez zamietnutia, to má vlastné tlačidlo).
     *
     * @return array<string, string>
     */
    public function decisionOptions(): array
    {
        $order = [ReturnOutcome::Replaced, ReturnOutcome::Repaired, ReturnOutcome::Discount, ReturnOutcome::Refunded];

        return collect($order)->mapWithKeys(fn (ReturnOutcome $outcome) => [$outcome->value => $outcome->getLabel()])->all();
    }

    /** Na mobile prehľad nad číslom, plávajúce hlavné tlačidlo a „…“ (rovnako ako detail objednávky). */
    public function getPageClasses(): array
    {
        return [...parent::getPageClasses(), 'admin-mhead-top', 'admin-order-page'];
    }

    public function getHeading(): string|Htmlable
    {
        $request = $this->record;

        // Na mobile len číslo, typ je v riadku nad ním (F-M-Vratenie).
        return new HtmlString('<span class="admin-mobile-hidden">'.e($request->type->getLabel()).' </span>'.e($request->number)
            .' <span class="admin-heading-badge fi-badge fi-color fi-color-'.e($request->status->getColor()).' fi-text-color-700">'.e($request->status->getLabel()).'</span>');
    }

    public function getSubheading(): string|Htmlable
    {
        $request = $this->record;
        $order = $request->order;

        $wide = implode(' <span class="admin-sep">·</span> ', [
            e(__('returns::admin.received_at', ['time' => AdminColumns::relativeDay($request->created_at).' '.$request->created_at->format('H:i')])),
            e(__('returns::admin.order_short')).' <a class="admin-link" href="'.e(OrderResource::getUrl('view', ['record' => $order])).'">#'.e($order->number).'</a>',
            e($order->billing_name),
        ]);

        return new HtmlString('<span class="admin-mobile-hidden">'.$wide.'</span>'
            .'<span class="admin-mobile-only">'.e($request->type->getLabel().' · '.$order->billing_name.' · #'.$order->number).'</span>'
            .'<a href="'.e(ReturnRequestResource::getUrl('index')).'" class="admin-mobile-back admin-mobile-only" aria-label="'.e(__('returns::admin.back')).'">'
            .\Filament\Support\generate_icon_html(Heroicon::ChevronLeft)?->toHtml().'</a>');
    }

    protected function getHeaderActions(): array
    {
        $t = fn (string $key, array $replace = []) => __('returns::admin.'.$key, $replace);
        $open = fn () => in_array($this->record->status, [ReturnStatus::New, ReturnStatus::InProgress], true);

        return [
            ActionGroup::make([
                Action::make('startProgress')->label($t('actions.start'))->icon(Heroicon::OutlinedPlayCircle)
                    ->visible(fn () => $this->record->status === ReturnStatus::New)
                    ->requiresConfirmation()->modalDescription($t('actions.start_help'))
                    ->schema([Toggle::make('notify')->label($t('notify_customer'))->default(false)])
                    ->action(function (array $data, ChangeReturnStatus $change): void {
                        $change->handle($this->record, ReturnStatus::InProgress, null, (bool) ($data['notify'] ?? false));
                        $this->changed();
                    }),
                $this->changeStatusAction(),
                // Protokol o reklamácii / odstúpení na tlač a podpis.
                Action::make('protocol')->label($t('protocol'))->icon(Heroicon::OutlinedDocumentText)
                    ->action(fn () => response()->streamDownload(
                        fn () => print (ReturnProtocol::pdf($this->record)),
                        'protokol-'.$this->record->number.'.pdf',
                        ['Content-Type' => 'application/pdf'],
                    )),
                // Dobropis k faktúre objednávky (ak je zapnutý modul dokladov).
                Action::make('creditNote')->label($t('credit_note'))->icon(Heroicon::OutlinedReceiptRefund)
                    ->visible(fn () => ReturnProtocol::invoiceFor($this->record) !== null && $this->record->credit_note_id === null)
                    ->requiresConfirmation()->modalDescription($t('credit_note_help'))
                    ->action(function () use ($t): void {
                        $creditNote = app(IssueInvoice::class)->creditNote(ReturnProtocol::invoiceFor($this->record));
                        $this->record->update(['credit_note_id' => $creditNote->id]);
                        Notification::make()->success()->title($t('credit_note_created', ['number' => $creditNote->number]))->send();
                    }),
                // Na mobile je Zamietnuť v menu „…“.
                $this->rejectAction('rejectMobile')->extraAttributes(['class' => 'admin-mobile-only']),
            ])->label($t('actions.more'))->link()->color('gray')->icon(Heroicon::ChevronDown)->iconPosition(IconPosition::After)
                ->extraAttributes(['class' => 'admin-order-more']),
            $this->rejectAction('reject')->icon(Heroicon::XMark)->outlined()->extraAttributes(['class' => 'admin-mobile-hidden']),
            Action::make('accept')->extraAttributes(['class' => 'admin-order-next'])->label(fn () => $t('actions.accept.'.$this->record->type->value))->icon(Heroicon::Check)
                ->visible($open)
                ->modalHeading(fn () => $t('actions.accept.'.$this->record->type->value))->modalSubmitActionLabel(fn () => $t('actions.accept.'.$this->record->type->value))
                // Predvyplnené rozhodnutím z karty Riešenie.
                ->fillForm(fn () => [
                    'outcome' => ReturnOutcome::tryFrom((string) ($this->decision['outcome'] ?? ''))?->value ?? $this->suggestedOutcome()->value,
                    'refund_amount' => $this->decision['refund_amount'] ?? $this->record->refund_amount,
                    'resolution' => $this->decision['resolution'] ?? null,
                    'notify' => true,
                ])
                ->schema([
                    Radio::make('outcome')->label($t('outcome'))->required()->live()->columns(2)
                        ->extraAttributes(['class' => 'admin-radio-cards'])
                        ->options(collect(ReturnOutcome::cases())->reject(fn (ReturnOutcome $outcome) => $outcome === ReturnOutcome::Rejected)
                            ->mapWithKeys(fn (ReturnOutcome $outcome) => [$outcome->value => $outcome->getLabel()])->all()),
                    MoneyInput::make('refund_amount', $this->record->order->currency)->label($t('refund_amount'))
                        ->visible(fn ($get) => in_array($get('outcome'), [ReturnOutcome::Refunded->value, ReturnOutcome::Discount->value], true)),
                    Textarea::make('resolution')->label($t('actions.reply'))->helperText($t('resolution_help'))->rows(3)->maxLength(2000),
                    Toggle::make('notify')->label($t('notify_customer'))->default(true),
                ])
                ->action(function (array $data, ChangeReturnStatus $change): void {
                    $change->decide(
                        $this->record, ReturnStatus::Accepted, ReturnOutcome::from($data['outcome']),
                        isset($data['refund_amount']) ? (int) $data['refund_amount'] : null, $data['resolution'] ?? null, (bool) ($data['notify'] ?? true),
                    );
                    $this->changed();
                }),
            Action::make('complete')->extraAttributes(['class' => 'admin-order-next'])->label($t('actions.complete'))->icon(Heroicon::Check)
                ->visible(fn () => $this->record->status === ReturnStatus::Accepted)
                ->schema([
                    Textarea::make('resolution')->label($t('actions.reply'))->helperText($t('resolution_help'))->rows(3)->maxLength(2000),
                    Toggle::make('notify')->label($t('notify_customer'))->default(true),
                ])
                ->action(function (array $data, ChangeReturnStatus $change): void {
                    $change->handle(
                        $this->record, ReturnStatus::Completed, $data['resolution'] ?? null, (bool) ($data['notify'] ?? true),
                    );
                    $this->changed();
                }),
        ];
    }

    /** Ľubovoľná zmena stavu a výsledku (aj späť), pre opravy omylov. */
    private function changeStatusAction(): Action
    {
        $t = fn (string $key) => __('returns::admin.'.$key);

        return Action::make('changeStatus')
            ->label($t('change_status'))
            ->icon(Heroicon::OutlinedArrowPath)
            ->fillForm(fn () => ['status' => $this->record->status, 'resolution' => $this->record->resolution, 'outcome' => $this->record->outcome,
                'refund_amount' => $this->record->refund_amount, 'notify' => true])
            ->schema([
                Select::make('status')->label($t('status'))->options(ReturnStatus::class)->required()->native(false),
                Select::make('outcome')->label($t('outcome'))->options(ReturnOutcome::class)->native(false)->live(),
                MoneyInput::make('refund_amount', $this->record->order->currency)->label($t('refund_amount'))
                    ->visible(fn ($get) => in_array($get('outcome') instanceof ReturnOutcome ? $get('outcome')->value : $get('outcome'), ['refunded', 'discount'], true)),
                Textarea::make('resolution')->label($t('resolution'))->helperText($t('resolution_help'))->rows(3)->maxLength(2000),
                Toggle::make('notify')->label($t('notify_customer'))->default(true),
            ])
            ->action(function (array $data, ChangeReturnStatus $change): void {
                $status = $data['status'] instanceof ReturnStatus ? $data['status'] : ReturnStatus::from($data['status']);
                $outcome = $data['outcome'] ?? null;
                $outcome = $outcome instanceof ReturnOutcome ? $outcome : ($outcome ? ReturnOutcome::from($outcome) : null);
                $change->decide($this->record, $status, $outcome, isset($data['refund_amount']) ? (int) $data['refund_amount'] : null,
                    $data['resolution'] ?? null, (bool) ($data['notify'] ?? true));
                $this->changed();
            });
    }

    /** Výsledok predvyplnený podľa toho, čo zákazník chce (odstúpenie = vrátenie peňazí). */
    private function suggestedOutcome(): ReturnOutcome
    {
        if ($this->record->type === ReturnType::Withdrawal) {
            return ReturnOutcome::Refunded;
        }

        return match ($this->record->preferred_resolution) {
            ComplaintResolution::Repair => ReturnOutcome::Repaired,
            ComplaintResolution::Refund => ReturnOutcome::Refunded,
            ComplaintResolution::Discount => ReturnOutcome::Discount,
            default => ReturnOutcome::Replaced,
        };
    }

    private function changed(): void
    {
        $this->record->refresh();
        Notification::make()->success()->title(__('returns::admin.status_changed'))->send();
    }

    /** Zamietnutie žiadosti s odpoveďou zákazníkovi (tlačidlo v hlavičke, na mobile v menu „…“). */
    private function rejectAction(string $name): Action
    {
        $t = fn (string $key, array $replace = []) => __('returns::admin.'.$key, $replace);
        $open = fn () => in_array($this->record->status, [ReturnStatus::New, ReturnStatus::InProgress], true);

        return Action::make($name)->label($t('actions.reject'))->color('danger')
            ->visible($open)
            ->modalHeading($t('actions.reject_heading'))->modalSubmitActionLabel($t('actions.reject'))
            ->fillForm(fn () => ['resolution' => $this->decision['resolution'] ?? null, 'notify' => true])
            ->schema([
                Textarea::make('resolution')->label($t('actions.reply'))->helperText($t('resolution_help'))->required()->rows(4)->maxLength(2000),
                Toggle::make('notify')->label($t('notify_customer'))->default(true),
            ])
            ->action(function (array $data, ChangeReturnStatus $change): void {
                $change->decide(
                    $this->record, ReturnStatus::Rejected, ReturnOutcome::Rejected, null, $data['resolution'], (bool) ($data['notify'] ?? true),
                );
                $this->changed();
            });
    }
}
