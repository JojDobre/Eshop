<?php

namespace Modules\Orders\Filament\Resources\Orders;

use App\Core\Support\Price;
use App\Filament\AdminGroup;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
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
use Filament\Tables\Grouping\Group as TableGroup;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Illuminate\View\ComponentAttributeBag;
use Modules\Orders\Actions\AddOrderNote;
use Modules\Orders\Actions\IssueDownloads;
use Modules\Orders\CheckoutFields;
use Modules\Orders\Filament\Resources\Orders\Pages\ListOrders;
use Modules\Orders\Filament\Resources\Orders\Pages\ViewOrder;
use Modules\Orders\Filament\ShipmentActions;
use Modules\Orders\Filament\Widgets\OrdersToProcess;
use Modules\Orders\Models\DownloadLink;
use Modules\Orders\Models\Order;
use Modules\Orders\Models\OrderHistoryEntry;
use Modules\Orders\OrderStatus;
use Modules\Orders\PaymentStatus;
use Modules\Payments\PaymentType;
use Modules\Shipping\ShippingType;
use UnitEnum;

use function Filament\Support\generate_icon_html;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    // Slovenčina a čeština nepíšu názvy veľkými začiatočnými písmenami každého slova.
    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'number';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminGroup::Sales;
    }

    public static function getModelLabel(): string
    {
        return __('orders::admin.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('orders::admin.plural');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('orders.manage') ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = Order::query()->where('status', OrderStatus::New)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['number', 'email', 'billing_name'];
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $key) => __('orders::admin.'.$key);

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('items.product'))
            ->columns([
                TextColumn::make('number')->label($t('list.order'))->searchable()->weight('semibold')
                    ->formatStateUsing(fn (string $state) => '#'.$state)
                    ->description(fn (Order $record) => OrdersToProcess::when($record->created_at))
                    // Na mobile je hlavné meno zákazníka, číslo a čas sú pod ním.
                    ->extraCellAttributes(['data-mobile' => 'subtitle']),
                TextColumn::make('created_at')->label($t('created_at'))->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('billing_name')->label($t('customer'))
                    // Na tablete sú pod menom doprava a stav platby, stĺpce Doprava a Platba sú skryté (F-T-Objednavky).
                    ->description(fn (Order $record) => new HtmlString('<span class="admin-wide-only admin-tablet-hidden">'.e($record->billing_company ?: ($record->shipping_city ?: $record->billing_city)).'</span>'
                        .'<span class="admin-tablet-only">'.e((string) $record->shipping_method_name).' · '.self::paymentNote($record)->toHtml().'</span>'))
                    ->searchable(['billing_name', 'billing_company', 'email', 'phone'])
                    // Na mobile hlavný údaj riadku.
                    ->extraCellAttributes(['data-mobile' => 'primary']),
                TextColumn::make('status')->label($t('status'))->badge()
                    ->extraAttributes(['class' => 'admin-dot-badge']),
                ViewColumn::make('items')->label($t('list.items'))
                    ->view('orders::filament.tables.order-items')
                    ->extraCellAttributes(['data-mobile' => 'hidden'])
                    ->visibleFrom('lg'),
                TextColumn::make('shipping_method_name')->label($t('shipping'))
                    ->icon(fn (Order $record) => match ($record->shipping_type) {
                        ShippingType::Pickup => Heroicon::OutlinedBuildingStorefront,
                        ShippingType::PickupPoint => Heroicon::OutlinedMapPin,
                        ShippingType::None => Heroicon::OutlinedCloudArrowDown,
                        default => Heroicon::OutlinedTruck,
                    })
                    ->iconColor('gray')
                    ->extraCellAttributes(['data-mobile-end' => true])
                    ->toggleable(),
                TextColumn::make('payment_method_name')->label($t('list.payment'))
                    ->description(fn (Order $record) => self::paymentNote($record))
                    // Na mobile iba stav platby (Zaplatená, Čaká na platbu).
                    ->extraCellAttributes(['data-mobile' => 'note'])
                    ->toggleable(),
                TextColumn::make('total')->label($t('total'))
                    ->formatStateUsing(fn (Order $record) => Price::format($record->total, $record->currency))
                    ->weight('semibold')->alignEnd()->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->searchPlaceholder($t('list.search_placeholder'))
            // Zoskupenie podľa stavu je voliteľné, v poradí vybavovania: nové, spracúvajú sa, … , zrušené.
            ->groups([
                TableGroup::make('status')->label($t('status'))->titlePrefixedWithLabel(false)
                    ->orderQueryUsing(fn (Builder $query, string $direction) => $query->orderByRaw(
                        'CASE status '.collect(OrderStatus::cases())->map(fn (OrderStatus $status, int $i) => "WHEN '{$status->value}' THEN {$i}")->implode(' ').' ELSE 99 END '.($direction === 'desc' ? 'desc' : 'asc'),
                    )),
            ])
            ->filters([
                SelectFilter::make('status')->label($t('status'))->options(OrderStatus::class)->multiple(),
                SelectFilter::make('payment_status')->label($t('payment_status'))->options(PaymentStatus::class),
            ])
            ->recordUrl(fn (Order $record) => static::getUrl('view', ['record' => $record]))
            // Na mobile je každá objednávka samostatná karta.
            ->extraAttributes(['data-mobile-cards' => true, 'class' => 'admin-orders-table'])
            // Celý riadok je odkaz na detail, samostatná ikona v riadku netreba.
            ->recordActions([])
            ->toolbarActions([BulkActionGroup::make([ShipmentActions::bulk()])]);
    }

    /** Stav platby pod spôsobom platby: zaplatená, pri prevzatí (dobierka) alebo čaká na platbu. */
    private static function paymentNote(Order $record): HtmlString
    {
        $t = fn (string $key) => __('orders::admin.list.'.$key);

        [$text, $tone, $icon] = match (true) {
            $record->payment_status === PaymentStatus::Paid => [$t('paid'), 'success', Heroicon::Check],
            $record->status === OrderStatus::Cancelled => [$record->payment_status->getLabel(), 'muted', null],
            in_array($record->payment_type, [PaymentType::CashOnDelivery, PaymentType::Cash], true) => [$t('on_delivery'), 'muted', null],
            default => [$t('awaiting_payment'), 'warning', Heroicon::OutlinedClock],
        };

        $iconHtml = $icon ? generate_icon_html($icon, attributes: new ComponentAttributeBag(['class' => 'admin-inline-icon']))?->toHtml() : '';

        return new HtmlString('<span class="admin-tone-'.$tone.'">'.$iconHtml.e($text).'</span>');
    }

    public static function infolist(Schema $schema): Schema
    {
        $t = fn (string $key) => __('orders::admin.'.$key);

        return $schema->columns(['default' => 1, 'lg' => 3])->components([
            // Priebeh krokov s časom a menom toho, kto krok urobil.
            Section::make()->schema([View::make('orders::filament.order-progress')])->columnSpanFull()->extraAttributes(['class' => 'admin-order-progress-card']),
            Group::make()->columnSpan(['lg' => 2])->schema([
                // Poznámka zákazníka zvýraznená nad položkami.
                Section::make($t('customer_note'))->icon(Heroicon::OutlinedChatBubbleBottomCenterText)->iconColor('warning')
                    ->extraAttributes(['class' => 'admin-callout'])
                    ->visible(fn (Order $record) => filled($record->customer_note))
                    ->schema([TextEntry::make('customer_note')->hiddenLabel()]),
                Section::make($t('section_items'))
                    ->description(fn (Order $record) => __('orders::admin.pieces', ['count' => $record->items->sum('quantity')]))
                    ->extraAttributes(['class' => 'admin-flush'])
                    ->schema([View::make('orders::filament.order-lines')]),
                Section::make(__('orders::admin.shipments.title'))
                    ->visible(fn (Order $record) => $record->shipments()->exists())
                    ->schema([
                        RepeatableEntry::make('shipments')->hiddenLabel()
                            ->table([
                                TableColumn::make(__('orders::admin.shipments.carrier')),
                                TableColumn::make(__('orders::admin.shipments.tracking_number')),
                                TableColumn::make(__('orders::admin.shipments.status')),
                            ])
                            ->schema([
                                TextEntry::make('carrier')->formatStateUsing(fn ($state, $record) => $record->carrierService()?->label() ?? $state),
                                TextEntry::make('tracking_number')->placeholder('—')
                                    ->url(fn ($record) => $record->trackingUrl(), shouldOpenInNewTab: true),
                                TextEntry::make('status')->badge()
                                    ->helperText(fn ($record) => $record->status_text),
                            ]),
                    ]),
                // Odkazy na stiahnutie digitálnych produktov: vytvoriť bez e-mailu, skopírovať alebo poslať e-mailom.
                Section::make(__('orders::admin.downloads.title'))->key('downloads')
                    ->description(__('orders::admin.downloads.help'))
                    ->visible(fn (Order $record) => IssueDownloads::hasDigitalItems($record) || DownloadLink::query()->where('order_id', $record->id)->exists())
                    ->headerActions([
                        Action::make('createDownloadLinks')->label(__('orders::admin.downloads.create'))->icon(Heroicon::OutlinedLink)->color('gray')->size('sm')
                            ->action(function (Order $record, IssueDownloads $downloads): void {
                                $downloads->handle($record, sendEmail: false);
                                Notification::make()->success()->title(__('orders::admin.downloads.created'))->send();
                            }),
                        Action::make('emailDownloadLinks')->label(__('orders::admin.downloads.send'))->icon(Heroicon::OutlinedEnvelope)->size('sm')
                            ->requiresConfirmation()->modalDescription(__('orders::admin.downloads.send_help'))
                            ->action(function (Order $record, IssueDownloads $downloads): void {
                                $downloads->handle($record);
                                Notification::make()->success()->title(__('orders::admin.downloads.sent'))->send();
                            }),
                    ])
                    ->schema([
                        TextEntry::make('no_download_links')->hiddenLabel()->state(__('orders::admin.downloads.none'))
                            ->visible(fn (Order $record) => ! DownloadLink::query()->where('order_id', $record->id)->exists()),
                        RepeatableEntry::make('downloadLinks')->hiddenLabel()
                            ->visible(fn (Order $record) => DownloadLink::query()->where('order_id', $record->id)->exists())
                            ->table([
                                TableColumn::make(__('orders::admin.downloads.file')),
                                TableColumn::make(__('orders::admin.downloads.link')),
                                TableColumn::make(__('orders::admin.downloads.count'))->alignment('center'),
                                TableColumn::make(__('orders::admin.downloads.expires_at')),
                            ])
                            ->schema([
                                TextEntry::make('file_name'),
                                TextEntry::make('token')
                                    ->formatStateUsing(fn () => __('orders::admin.downloads.copy'))
                                    ->icon(Heroicon::OutlinedClipboardDocument)->color('primary')
                                    ->copyable()->copyableState(fn (DownloadLink $record) => $record->url())
                                    ->copyMessage(__('orders::admin.downloads.copied'))
                                    ->helperText(fn (DownloadLink $record) => $record->isUsable() ? null : __('orders::admin.downloads.unusable')),
                                TextEntry::make('downloads')->formatStateUsing(fn ($state, $record) => $record->max_downloads ? $state.' / '.$record->max_downloads : (string) $state),
                                TextEntry::make('expires_at')->dateTime()->placeholder('—'),
                            ]),
                    ]),
                Section::make($t('section_history'))->key('history')
                    ->headerActions([
                        Action::make('addNoteInline')->label(__('orders::admin.actions.add_note'))->icon(Heroicon::OutlinedPencilSquare)->color('gray')->size('sm')
                            ->schema([Textarea::make('note')->label(__('orders::admin.actions.note'))->helperText(__('orders::admin.actions.note_help'))->required()->maxLength(2000)->rows(4)])
                            ->action(function (Order $record, array $data, AddOrderNote $addNote): void {
                                $user = auth()->user();
                                $addNote->handle($record, $data['note'], $user instanceof User ? $user : null);
                                $record->load('history.user');
                                Notification::make()->success()->title(__('orders::admin.actions.note_added'))->send();
                            }),
                    ])
                    ->schema([
                        RepeatableEntry::make('history')->hiddenLabel()->contained(false)->extraAttributes(['class' => 'admin-timeline'])->schema([
                            TextEntry::make('description')->hiddenLabel()
                                ->state(fn (OrderHistoryEntry $record) => $record->description())
                                ->helperText(fn (OrderHistoryEntry $record) => $record->created_at->format(app()->getLocale() === 'en' ? 'j M Y H:i' : 'j. n. Y H:i')
                                    .' · '.($record->user?->name ?? __('orders::admin.history.system'))),
                        ]),
                    ]),
            ]),
            Group::make()->schema([
                Section::make($t('section_customer'))->schema([
                    View::make('orders::filament.order-customer')->viewData(fn (Order $record) => ['customerUrl' => self::customerUrl($record)]),
                ]),
                Section::make($t('shipping'))->schema([View::make('orders::filament.order-shipping')]),
                Section::make($t('section_payment'))->inlineLabel()->schema([
                    TextEntry::make('payment_method_name')->label($t('payment_method_short')),
                    TextEntry::make('payment_status')->label($t('payment_status'))->badge()
                        ->helperText(fn (Order $record) => $record->paid_at?->format(app()->getLocale() === 'en' ? 'j M Y H:i' : 'j. n. Y H:i')),
                    TextEntry::make('variable_symbol')->label($t('variable_symbol'))->state(fn (Order $record) => $record->variableSymbol())->copyable(),
                    TextEntry::make('legal_consents')->label($t('legal_consents'))
                        ->state(fn (Order $record) => collect($record->legal_consents ?? [])
                            ->map(fn (array $consent) => $consent['title'].' ('.__('orders::admin.version', ['version' => $consent['version']]).')')->all() ?: null)
                        ->listWithLineBreaks()->placeholder('—'),
                    TextEntry::make('order_fields')->label(__('orders::admin.additional_details'))
                        ->state(fn (Order $record) => collect(CheckoutFields::display($record->id))->map(fn ($value, $label) => $label.': '.$value)->values()->all() ?: null)
                        ->listWithLineBreaks()
                        ->visible(fn (Order $record) => CheckoutFields::display($record->id) !== []),
                ]),
            ]),
        ]);
    }

    /** Odkaz na zákazníka v administrácii (iba so zapnutým modulom zákazníkov a oprávnením). */
    public static function customerUrl(Order $order): ?string
    {
        $resource = 'Modules\\Customers\\Filament\\Resources\\Customers\\CustomerResource';
        $customerId = $order->getAttribute('customer_id');

        return $customerId && class_exists($resource) && $resource::canAccess() ? $resource::getUrl('edit', ['record' => $customerId]) : null;
    }

    /** @var list<class-string> Záložky v detaile objednávky dodané inými modulmi (napr. doklady). */
    private static array $extraRelations = [];

    /**
     * @param  class-string  $relationManager
     */
    public static function registerRelationManager(string $relationManager): void
    {
        if (! in_array($relationManager, self::$extraRelations, true)) {
            self::$extraRelations[] = $relationManager;
        }
    }

    public static function getRelations(): array
    {
        return self::$extraRelations;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['items.order', 'history.user']);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrders::route('/'),
            'view' => ViewOrder::route('/{record}'),
        ];
    }
}
