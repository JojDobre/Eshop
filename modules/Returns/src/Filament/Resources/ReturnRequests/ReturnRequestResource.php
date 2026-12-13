<?php

namespace Modules\Returns\Filament\Resources\ReturnRequests;

use App\Filament\AdminGroup;
use App\Filament\Tables\AdminColumns;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Modules\Invoices\Models\Invoice;
use Modules\Orders\Filament\Resources\Orders\OrderResource;
use Modules\Returns\Filament\Resources\ReturnRequests\Pages\ListReturnRequests;
use Modules\Returns\Filament\Resources\ReturnRequests\Pages\ViewReturnRequest;
use Modules\Returns\Models\ReturnRequest;
use Modules\Returns\ReturnOutcome;
use Modules\Returns\ReturnStatus;
use Modules\Returns\ReturnType;
use UnitEnum;

class ReturnRequestResource extends Resource
{
    protected static ?string $model = ReturnRequest::class;

    // Slovenčina a čeština nepíšu názvy veľkými začiatočnými písmenami každého slova.
    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUturnLeft;

    protected static ?int $navigationSort = 35;

    protected static ?string $slug = 'returns';

    protected static ?string $recordTitleAttribute = 'number';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminGroup::Sales;
    }

    public static function getModelLabel(): string
    {
        return __('returns::admin.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('returns::admin.plural');
    }

    public static function canAccess(): bool
    {
        return (bool) (auth()->user()?->can('returns.manage') || auth()->user()?->can('orders.manage'));
    }

    public static function canCreate(): bool
    {
        return false;
    }

    /** Počet otvorených žiadostí v menu. */
    public static function getNavigationBadge(): ?string
    {
        $open = ReturnRequest::query()->whereNotIn('status', [ReturnStatus::Rejected, ReturnStatus::Completed])->count();

        return $open > 0 ? (string) $open : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return ReturnRequest::query()->whereNotIn('status', [ReturnStatus::Rejected, ReturnStatus::Completed])->where('deadline_at', '<', now()->addDays(3))->exists()
            ? 'danger' : 'warning';
    }

    public static function infolist(Schema $schema): Schema
    {
        $t = fn (string $key) => __('returns::admin.'.$key);

        return $schema->columns(3)->components([
            Section::make()->columnSpanFull()->schema([View::make('returns::filament.return-progress')])->extraAttributes(['class' => 'admin-order-progress-card']),
            Group::make([
                // Popis od zákazníka zvýraznený nad tovarom.
                Section::make(fn (ReturnRequest $record) => __('returns::admin.reason_heading.'.$record->type->value))
                    ->icon(Heroicon::OutlinedChatBubbleBottomCenterText)->iconColor('danger')
                    ->extraAttributes(['class' => 'admin-callout is-danger'])
                    ->visible(fn (ReturnRequest $record) => filled($record->reason) || filled($record->photos))
                    ->schema([
                        TextEntry::make('reason')->hiddenLabel()->visible(fn (ReturnRequest $record) => filled($record->reason)),
                        // Fotky od zákazníka (F-Vratenie): náhľady, kliknutím sa otvoria v plnej veľkosti.
                        View::make('returns::filament.return-photos')->visible(fn (ReturnRequest $record) => filled($record->photos)),
                    ]),
                Section::make(fn (ReturnRequest $record) => __('returns::admin.items_heading.'.$record->type->value))
                    ->extraAttributes(['class' => 'admin-flush'])
                    ->headerActions([
                        Action::make('openOrder')->link()
                            ->label(fn (ReturnRequest $record) => __('returns::admin.order').' #'.$record->order->number)
                            ->url(fn (ReturnRequest $record) => OrderResource::getUrl('view', ['record' => $record->order_id])),
                    ])
                    ->schema([View::make('returns::filament.return-items')]),
                Section::make($t('section_resolution'))->inlineLabel()->schema([
                    TextEntry::make('preferred_resolution')->label($t('customer_wants'))->weight('semibold')
                        ->state(fn (ReturnRequest $record) => $record->type === ReturnType::Withdrawal ? __('returns::admin.outcomes.refunded') : $record->preferred_resolution?->getLabel())
                        ->placeholder('—'),
                    // Kým nie je rozhodnuté, riešenie a odpoveď sa vyberajú priamo v karte (F-Vratenie).
                    View::make('returns::filament.return-decision')
                        ->visible(fn (ReturnRequest $record) => $record->status->isUndecided()),
                    TextEntry::make('outcome')->label($t('outcome'))->badge()
                        ->visible(fn (ReturnRequest $record) => ! $record->status->isUndecided())
                        ->formatStateUsing(fn (?string $state) => $state ? ReturnOutcome::from($state)->getLabel() : null)
                        ->color(fn (?string $state) => $state === ReturnOutcome::Rejected->value ? 'danger' : 'success')
                        ->placeholder($t('not_decided')),
                    TextEntry::make('refund_amount')->label($t('refund_amount'))
                        ->formatStateUsing(fn (ReturnRequest $record) => format_price((int) $record->refund_amount, $record->order->currency))
                        ->visible(fn (ReturnRequest $record) => $record->refund_amount !== null),
                    TextEntry::make('resolution')->label($t('reply'))->placeholder('—')
                        ->visible(fn (ReturnRequest $record) => ! $record->status->isUndecided()),
                ]),
                Section::make($t('section_history'))->key('history')
                    ->schema([View::make('returns::filament.return-history')]),
            ])->columnSpan(['lg' => 2]),
            Group::make([
                Section::make($t('deadline_at'))
                    ->visible(fn (ReturnRequest $record) => ! $record->status->isClosed())
                    ->schema([View::make('returns::filament.return-deadline')]),
                Section::make($t('customer'))->schema([View::make('returns::filament.return-customer')]),
                Section::make($t('section_refund'))->inlineLabel()
                    ->visible(fn (ReturnRequest $record) => filled($record->refund_account) || $record->credit_note_id !== null)
                    ->schema([
                        TextEntry::make('refund_account')->label($t('iban'))->copyable()->placeholder('—'),
                        TextEntry::make('credit_note')->label($t('credit_note_label'))
                            ->state(fn (ReturnRequest $record) => class_exists(Invoice::class) ? Invoice::query()->whereKey($record->credit_note_id)->value('number') : null)
                            ->visible(fn (ReturnRequest $record) => $record->credit_note_id !== null),
                    ]),
            ])->columnSpan(['lg' => 1]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $key) => __('returns::admin.'.$key);

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('order'))
            ->columns([
                // Číslo žiadosti, pod ním kedy prišla a k akej objednávke.
                TextColumn::make('number')->label($t('request'))->weight('semibold')
                    ->searchable(query: fn (Builder $query, string $search) => $query->where('number', 'like', '%'.$search.'%')
                        ->orWhereHas('order', fn (Builder $order) => $order->where('number', 'like', '%'.$search.'%')->orWhere('billing_name', 'like', '%'.$search.'%')))
                    ->description(fn (ReturnRequest $record) => AdminColumns::relativeDay($record->created_at).($record->order ? ' · #'.$record->order->number : ''))
                    ->extraCellAttributes(['data-mobile' => 'hidden']),
                // Zákazník a dôvod žiadosti.
                // Na tablete pred dôvodom aj typ (stĺpec Typ je skrytý – F-T-Vratenia).
                TextColumn::make('order.billing_name')->label($t('customer_reason'))->weight('medium')
                    ->description(fn (ReturnRequest $record) => new HtmlString('<span class="admin-tablet-only">'.e(__('returns::admin.types_short.'.$record->type->value)).' · </span>'
                        .e(Str::limit((string) $record->reason, 60))))
                    ->extraCellAttributes(['data-mobile' => 'hidden']),
                TextColumn::make('type')->label($t('type'))->badge()
                    ->formatStateUsing(fn (ReturnType $state) => __('returns::admin.types_short.'.$state->value))
                    ->color(fn (ReturnType $state) => self::typeTone($state))
                    ->extraCellAttributes(['data-mobile' => 'hidden']),
                // Lehota: dátum a koľko dní ostáva; pri vybavenej žiadosti sa nezobrazuje.
                TextColumn::make('deadline_at')->label($t('deadline_at'))->sortable()
                    ->state(fn (ReturnRequest $record) => $record->status->isClosed() ? null : $record->deadline_at)
                    ->formatStateUsing(fn (ReturnRequest $record) => __('returns::admin.deadline_short', ['date' => $record->deadline_at->format('j. n.')]))
                    ->description(fn (ReturnRequest $record) => $record->status->isClosed() ? null
                        : trans_choice('returns::admin.days_left_short', $record->daysLeft(), ['count' => $record->daysLeft()]))
                    ->color(fn (ReturnRequest $record) => match (true) {
                        $record->status->isClosed() => null,
                        $record->daysLeft() <= 3 => 'danger',
                        $record->daysLeft() <= 14 => 'warning',
                        default => null,
                    })
                    ->placeholder('—')
                    ->extraCellAttributes(['data-mobile' => 'hidden']),
                TextColumn::make('status')->label($t('status'))->badge()
                    ->extraAttributes(['class' => 'admin-dot-badge'])
                    ->extraCellAttributes(['data-mobile' => 'hidden']),
                TextColumn::make('created_at')->label($t('created_at'))->date()->sortable()->toggleable(isToggledHiddenByDefault: true),
                // Telefón: karta so zákazníkom, typom, dôvodom, stavom a lehotou (F-M-Vratenia).
                ViewColumn::make('admin_mobile')->label('')->view('returns::filament.tables.return-card')
                    ->extraHeaderAttributes(['class' => 'admin-mrow-cell'])
                    ->extraCellAttributes(['class' => 'admin-mrow-cell', 'data-mobile' => 'primary']),
            ])
            ->extraAttributes(['class' => 'admin-returns-table'])
            ->filters([
                SelectFilter::make('status')->label($t('status'))->options(ReturnStatus::class),
                SelectFilter::make('type')->label($t('type'))->options(ReturnType::class),
            ])
            ->defaultSort('deadline_at')
            ->searchPlaceholder($t('search'))
            ->recordActions([]);
    }

    /** Farba štítku typu: reklamácia ružová, odstúpenie modrá (F-Vratenia). */
    public static function typeTone(ReturnType $type): string
    {
        return $type === ReturnType::Complaint ? 'danger' : 'info';
    }

    public static function getPages(): array
    {
        return [
            'index' => ListReturnRequests::route('/'),
            'view' => ViewReturnRequest::route('/{record}'),
        ];
    }

    /** V menu pod položkou „OrderResource“ (zobrazí sa po jej otvorení), aby bolo hlavné menu krátke. */
    public static function getNavigationParentItem(): ?string
    {
        // Ak modul s nadradenou položkou nie je zapnutý alebo prístupný, položka ostane samostatná.
        return class_exists(OrderResource::class) && OrderResource::canAccess() ? OrderResource::getNavigationLabel() : null;
    }
}
