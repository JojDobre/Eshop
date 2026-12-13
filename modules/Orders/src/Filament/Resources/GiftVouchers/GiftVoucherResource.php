<?php

namespace Modules\Orders\Filament\Resources\GiftVouchers;

use App\Core\Support\Currencies;
use App\Core\Support\Price;
use App\Filament\AdminGroup;
use App\Filament\Forms\MoneyInput;
use App\Filament\Tables\AdminColumns;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;
use Modules\Orders\Filament\Resources\Coupons\CouponResource;
use Modules\Orders\Filament\Resources\GiftVouchers\Pages\ManageGiftVouchers;
use Modules\Orders\Filament\Resources\Orders\OrderResource;
use Modules\Orders\GiftVouchers;
use Modules\Orders\GiftVoucherSettings;
use Modules\Orders\Models\GiftVoucher;
use Modules\Orders\Models\GiftVoucherUsage;
use UnitEnum;

class GiftVoucherResource extends Resource
{
    protected static ?string $model = GiftVoucher::class;

    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;

    protected static ?int $navigationSort = 21;

    protected static ?string $slug = 'gift-vouchers';

    protected static ?string $recordTitleAttribute = 'code';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminGroup::Sales;
    }

    public static function getModelLabel(): string
    {
        return __('orders::admin.vouchers.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('orders::admin.vouchers.plural');
    }

    public static function canAccess(): bool
    {
        return GiftVoucherSettings::isEnabled() && (auth()->user()?->can('orders.manage') ?? false);
    }

    /**
     * Úprava: platnosť, aktívnosť a poznámka (hodnotu a zostatok mení iba čerpanie).
     */
    public static function form(Schema $schema): Schema
    {
        $t = fn (string $key, array $replace = []) => __('orders::admin.vouchers.'.$key, $replace);

        // Detail podľa F-M-Poukazky-uprava: karta s kódom, e-mail s opätovným odoslaním, pohyby, platnosť a stav.
        return $schema->columns(1)->components([
            View::make('orders::filament.voucher-card'),
            TextEntry::make('recipient_email')->hiddenLabel()
                ->formatStateUsing(fn (string $state, GiftVoucher $record) => new HtmlString('<span class="admin-voucher-email-text">'.\Filament\Support\generate_icon_html(Heroicon::OutlinedEnvelope)?->toHtml()
                    .'<span>'.e($state).'<small class="'.($record->sent_at ? '' : 'is-warning').'">'.e($record->sent_at ? $t('sent_on', ['date' => $record->sent_at->format('j. n. Y')]) : $t('not_sent')).'</small></span></span>'))
                ->extraEntryWrapperAttributes(['class' => 'admin-voucher-email'])
                ->afterContent(self::resendAction('resendFromDetail')->link()->requiresConfirmation(false))
                ->visible(fn (?GiftVoucher $record) => filled($record?->recipient_email)),
            View::make('orders::filament.voucher-moves'),
            DatePicker::make('expires_at')->label($t('expires_at'))->native(false)->placeholder($t('no_expiry_short'))
                ->prefixIcon(Heroicon::OutlinedCalendar),
            Toggle::make('is_active')->label($t('is_active'))->helperText($t('is_active_help'))
                ->extraFieldWrapperAttributes(['class' => 'admin-toggle-end']),
            TextInput::make('note')->label($t('note'))->maxLength(255)->placeholder($t('note_placeholder')),
        ]);
    }

    /**
     * Formulár ručného vydania poukážky (napr. darček, náhrada za reklamáciu).
     *
     * @return list<Component|Field>
     */
    public static function issueFields(): array
    {
        $t = fn (string $key) => __('orders::admin.vouchers.'.$key);
        $currencies = app(Currencies::class);

        return [
            // Mena len pri viacerých menách obchodu.
            Select::make('currency')->label($t('currency'))->required()->selectablePlaceholder(false)->live()
                ->options(collect($currencies->enabled())->mapWithKeys(fn (string $code) => [$code => $code])->all())
                ->default($currencies->default())
                ->visible(count($currencies->enabled()) > 1)->dehydratedWhenHidden(),
            MoneyInput::make('amount')->label($t('amount'))->hiddenLabel()->placeholder($t('custom_amount'))->required()->live(onBlur: true),
            TextInput::make('recipient_email')->label($t('recipient_email'))->email()->maxLength(255)->placeholder($t('email_placeholder')),
            Toggle::make('send')->label($t('send'))->helperText($t('send_help'))->default(true),
            // Zbalený riadok „Platnosť“ so súhrnom; predvolene podľa nastavení poukážok (F-Poukazky).
            Section::make($t('validity'))->contained(false)->collapsible()->collapsed()
                ->extraAttributes(['class' => 'admin-acc'])
                ->description(fn (Get $get) => self::validitySummary($get('expires_at')))
                ->schema([
                    DatePicker::make('expires_at')->label($t('expires_at'))->hiddenLabel()->native(false)->live()
                        ->default(fn () => app(GiftVouchers::class)->defaultExpiry()?->toDateString())
                        ->minDate(today())->placeholder($t('no_expiry_short')),
                ]),
            TextInput::make('note')->label($t('note'))->maxLength(255)->placeholder($t('note_placeholder'))->columnSpanFull(),
        ];
    }

    /** Súhrn platnosti: „12 mesiacov, do 10. 12. 2027“ alebo „Bez obmedzenia“. */
    public static function validitySummary(mixed $date): string
    {
        if (blank($date)) {
            return __('orders::admin.vouchers.no_expiry_short');
        }

        $until = Carbon::parse($date);
        $months = max(0, (int) round(today()->diffInMonths($until)));

        return trans_choice('orders::admin.vouchers.validity_summary', $months, ['count' => $months, 'date' => $until->format('j. n. Y')]);
    }

    /** Opätovné odoslanie poukážky príjemcovi (v menu riadku aj v detaile pri e-maile). */
    private static function resendAction(string $name): Action
    {
        return Action::make($name)->label(fn (GiftVoucher $record) => __('orders::admin.vouchers.'.($record->sent_at ? 'resend' : 'send_now')))
            ->visible(fn (GiftVoucher $record) => filled($record->recipient_email))
            ->requiresConfirmation()
            ->action(function (GiftVoucher $record): void {
                app(GiftVouchers::class)->send([$record], (string) $record->recipient_email, $record->order?->billing_name, $record->order?->locale);
                Notification::make()->success()->title(__('orders::admin.vouchers.sent'))->send();
            });
    }

    /**
     * Upozornenie pri platnej poukážke so zostatkom, ktorej platnosť končí do 30 dní.
     *
     * @return list<array{text: string}>
     */
    public static function warnings(GiftVoucher $record): array
    {
        if (self::status($record) !== 'valid' || $record->expires_at === null) {
            return [];
        }

        $days = (int) today()->diffInDays($record->expires_at->copy()->startOfDay());

        return $days <= 30 ? [['text' => trans_choice('orders::admin.vouchers.expires_soon', $days, ['count' => $days])]] : [];
    }

    /** Stav poukážky: platná, vyčerpaná, expirovaná alebo vypnutá. */
    public static function status(GiftVoucher $record): string
    {
        return match (true) {
            ! $record->is_active => 'inactive',
            $record->balance <= 0 => 'used',
            $record->expires_at !== null && $record->expires_at->isPast() => 'expired',
            default => 'valid',
        };
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $key) => __('orders::admin.vouchers.'.$key);

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('order'))
            ->columns([
                TextColumn::make('code')->label($t('voucher'))->searchable(['code', 'recipient_email', 'note'])->copyable()->fontFamily('mono')->weight('semibold')
                    // Kód s ikonou upozornenia, keď sa blíži koniec platnosti (F-Poukazky).
                    ->formatStateUsing(fn (GiftVoucher $record) => ($warnings = self::warnings($record)) === [] ? $record->formattedCode() : new HtmlString(e($record->formattedCode())
                        .'<span class="admin-inline-warn" title="'.e($warnings[0]['text']).'"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 2 20h20z"/><path d="M12 10v4M12 17h.01"/></svg></span>'))
                    ->description(fn (GiftVoucher $record) => $record->recipient_email ?: $record->note)
                    ->extraCellAttributes(['data-mobile' => 'hidden'])->wrap(false),
                ViewColumn::make('balance')->label($t('balance'))->sortable()->view('orders::filament.tables.voucher-balance'),
                TextColumn::make('expires_at')->label($t('expires_at'))->date()->placeholder($t('no_expiry'))->sortable()
                    ->color(fn (GiftVoucher $record) => $record->expires_at?->isPast() ? 'danger' : null),
                TextColumn::make('order.number')->label($t('origin'))->placeholder($t('manual'))
                    ->formatStateUsing(fn (?string $state) => $state ? '#'.$state : null)
                    ->color(fn (GiftVoucher $record) => $record->order_id ? 'primary' : 'gray')
                    ->url(fn (GiftVoucher $record) => $record->order_id ? OrderResource::getUrl('view', ['record' => $record->order_id]) : null),
                TextColumn::make('recipient_email')->label($t('recipient_email'))->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('is_active')->label($t('status'))->badge()
                    ->state(fn (GiftVoucher $record) => self::status($record))
                    ->formatStateUsing(fn (string $state) => $t('statuses.'.$state))
                    ->color(fn (string $state) => match ($state) {
                        'valid' => 'success',
                        'expired' => 'danger',
                        default => 'gray',
                    })
                    ->extraAttributes(['class' => 'admin-dot-badge']),
                TextColumn::make('created_at')->label($t('created_at'))->date()->sortable()->toggleable(isToggledHiddenByDefault: true),
                // Telefón: dlaždica s darčekom, kód, zostatok · platnosť, štítok pri inom stave ako platná (F-M-Poukazky).
                AdminColumns::mobileRow(
                    tile: fn () => ['bg' => '#eef2ff', 'fg' => '#4f46e5', 'icon' => '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="8" width="18" height="13" rx="2"/><path d="M3 12h18M12 8v13M12 8S10.5 3.5 8 4.5 9 8 12 8zm0 0s1.5-4.5 4-3.5S15 8 12 8z"/></svg>'],
                    title: fn (GiftVoucher $record) => $record->formattedCode(),
                    meta: fn (GiftVoucher $record) => collect([
                        Price::format($record->balance, $record->currency).' '.$t('of').' '.Price::format($record->initial_amount, $record->currency),
                        $record->expires_at ? __('orders::admin.vouchers.until', ['date' => $record->expires_at->format('j. n. Y')]) : null,
                    ])->filter()->implode(' · '),
                    warnings: fn (GiftVoucher $record) => self::warnings($record),
                    badge: fn (GiftVoucher $record) => ($status = self::status($record)) === 'valid' ? null
                        : ['text' => $t('statuses.'.$status), 'tone' => $status === 'expired' ? 'danger' : 'gray'],
                )->extraCellAttributes(['class' => 'admin-mrow-cell admin-mrow-mono', 'data-mobile' => 'primary']),
            ])
            ->extraAttributes(['class' => 'admin-vouchers-table'])
            ->searchPlaceholder($t('search'))
            ->defaultSort('created_at', 'desc')
            ->recordAction('edit')
            ->recordActions([
                ActionGroup::make([
                    Action::make('history')->label($t('history'))->icon(Heroicon::OutlinedClock)->color('gray')
                        ->modalSubmitAction(false)
                        ->modalContent(fn (GiftVoucher $record) => view('orders::filament.voucher-history', [
                            'voucher' => $record,
                            'usages' => GiftVoucherUsage::query()->where('gift_voucher_id', $record->id)->with('order')->latest('id')->get(),
                        ])),
                    self::resendAction('resend')->icon(Heroicon::OutlinedEnvelope)->color('gray'),
                    EditAction::make()->modalHeading($t('detail'))->modalWidth('md')
                        // F-M-Poukazky-uprava: „Odstrániť poukážku“ pod uložením, iba kým nebola použitá.
                        ->extraModalFooterActions(fn (GiftVoucher $record) => [
                            Action::make('deleteVoucher')->label($t('delete'))->color('danger')->link()
                                ->extraAttributes(['class' => 'admin-voucher-delete'])
                                ->visible(! $record->usages()->exists())
                                ->requiresConfirmation()->modalDescription($t('delete_help'))
                                ->cancelParentActions()
                                ->action(function () use ($record, $t): void {
                                    $record->delete();
                                    Notification::make()->success()->title($t('deleted'))->send();
                                }),
                        ]),
                ])->icon(Heroicon::EllipsisHorizontal)->color('gray'),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageGiftVouchers::route('/')];
    }

    /** V menu pod položkou „CouponResource“ (zobrazí sa po jej otvorení), aby bolo hlavné menu krátke. */
    public static function getNavigationParentItem(): ?string
    {
        return CouponResource::getNavigationLabel();
    }
}
