<?php

namespace Modules\Orders\Filament\Resources\Coupons;

use App\Core\Support\CurrencyContext;
use App\Core\Support\Price;
use App\Filament\AdminGroup;
use App\Filament\Forms\MoneyInput;
use App\Filament\Tables\AdminColumns;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Modules\Orders\CouponType;
use Modules\Orders\Filament\Resources\Coupons\Pages\ManageCoupons;
use Modules\Orders\Filament\Resources\Orders\OrderResource;
use Modules\Orders\Models\Coupon;
use UnitEnum;

class CouponResource extends Resource
{
    protected static ?string $model = Coupon::class;

    // Slovenčina a čeština nepíšu názvy veľkými začiatočnými písmenami každého slova.
    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static ?int $navigationSort = 20;

    protected static ?string $recordTitleAttribute = 'code';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminGroup::Sales;
    }

    public static function getModelLabel(): string
    {
        return __('orders::admin.coupons.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('orders::admin.coupons.plural');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('orders.manage') ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        $t = fn (string $key, array $replace = []) => __('orders::admin.coupons.'.$key, $replace);
        $type = fn (Get $get) => $get('type') instanceof CouponType ? $get('type') : CouponType::tryFrom((string) $get('type'));
        $currency = app(CurrencyContext::class)->current();

        return $schema->components([
            // Koľkokrát bol kupón použitý a odkaz na tieto objednávky (F-M-Kupony, úprava).
            Text::make(fn (?Coupon $record) => new HtmlString(e(__('orders::admin.coupons.used_times', ['count' => $record?->used_count ?? 0]))
                .' · <a class="admin-link" href="'.e(OrderResource::getUrl('index', ['filters' => ['coupon_code' => ['value' => $record?->code]]])).'">'.e(__('orders::admin.coupons.orders_link')).'</a>'))
                ->visible(fn (?Coupon $record) => ($record?->used_count ?? 0) > 0)
                ->columnSpanFull(),
            // Náhľad kupónu nad formulárom (F-Kupony): kód a zhrnutie zľavy.
            View::make('orders::filament.coupon-preview')
                ->viewData(fn (Get $get) => self::previewData($get)),
            TextInput::make('code')->label($t('code'))->placeholder($t('code_placeholder'))->required()->markAsRequired(false)->maxLength(64)
                ->unique(ignoreRecord: true)->live(onBlur: true)
                ->extraInputAttributes(['class' => 'admin-code-input'])
                ->dehydrateStateUsing(fn (string $state) => Coupon::normalize($state))
                ->suffixAction(Action::make('generateCode')->label($t('generate'))->link()->icon(Heroicon::ArrowTrendingUp)
                    ->extraAttributes(['class' => 'admin-suffix-link'])
                    ->action(fn (Set $set) => $set('code', Str::upper(Str::random(8))))),
            TextInput::make('description')->label($t('description'))->placeholder($t('description_placeholder'))->maxLength(255)->live(onBlur: true),
            // Zľava: segmentový ovládač a pod ním úzke pole hodnoty.
            ToggleButtons::make('type')->label($t('discount'))->grouped()->required()->default(CouponType::Percent->value)->live()
                ->options(collect(CouponType::cases())->mapWithKeys(fn (CouponType $case) => [$case->value => $t('types_short.'.$case->value)])->all())
                ->extraFieldWrapperAttributes(['class' => 'admin-field-tight']),
            TextInput::make('value')->label($t('percent'))->hiddenLabel()->placeholder('10')->integer()->minValue(1)->maxValue(100)->suffix('%')->required()->live(onBlur: true)
                ->extraFieldWrapperAttributes(['class' => 'admin-field-narrow'])
                ->visible(fn (Get $get) => $type($get) === CouponType::Percent),
            // Pole sumy zdieľa stav s percentami: na sumu prevádza iba pri type „Suma“.
            MoneyInput::make('value')->label($t('amount'))->hiddenLabel()->placeholder('5,00')->suffix(MoneyInput::symbol($currency))->required()->live(onBlur: true)
                ->formatStateUsing(fn ($state, Get $get) => $type($get) === CouponType::Fixed && is_numeric($state)
                    ? MoneyInput::localized(Price::toDecimal((int) $state, $currency))
                    : $state)
                ->extraFieldWrapperAttributes(['class' => 'admin-field-narrow'])
                ->visible(fn (Get $get) => $type($get) === CouponType::Fixed),
            // Platnosť a podmienky: na tablete a mobile zbalené riadky (F-T/F-M-Kupony), na PC rozbalené bez hlavičky (F-Kupony).
            Section::make($t('validity'))
                ->icon(Heroicon::OutlinedCalendar)
                ->description(fn (Get $get) => self::validitySummary($get('starts_at'), $get('ends_at')))
                ->extraAttributes(['class' => 'admin-acc admin-acc-wide-open'])
                ->contained(false)->collapsible()->collapsed()
                ->schema([
                    Fieldset::make($t('validity'))->contained(false)->schema([
                        DateTimePicker::make('starts_at')->label($t('starts_at'))->hiddenLabel()->placeholder($t('starts_now'))->native(false)->seconds(false)
                            ->displayFormat('j. n. Y H:i')->prefixIcon(Heroicon::OutlinedCalendar)->live(),
                        DateTimePicker::make('ends_at')->label($t('ends_at'))->hiddenLabel()->placeholder($t('no_end'))->native(false)->seconds(false)
                            ->displayFormat('j. n. Y H:i')->prefixIcon(Heroicon::OutlinedCalendar)->after('starts_at')->live(),
                    ])->columns(2)->columnSpanFull()->extraAttributes(['class' => 'admin-panel-pair admin-plain-fieldset']),
                ]),
            Section::make($t('conditions'))
                ->icon(Heroicon::OutlinedShoppingCart)
                ->description(fn (Get $get) => collect([
                    filled($get('min_order_amount')) ? $t('over', ['amount' => $get('min_order_amount').' '.MoneyInput::symbol($currency)]) : $t('no_minimum'),
                    filled($get('usage_limit')) ? $t('usage_max', ['count' => $get('usage_limit')]) : $t('no_limit'),
                    $get('first_order_only') ? $t('new_customers') : $t('all_customers'),
                ])->implode(' · '))
                ->extraAttributes(['class' => 'admin-acc admin-acc-wide-open'])
                ->contained(false)->collapsible()->collapsed()
                ->schema([
                    // Podmienky ako zbalené riadky s aktuálnou hodnotou (F-Kupony).
                    Section::make($t('min_order'))
                        ->icon(Heroicon::OutlinedShoppingCart)
                        ->description(fn (Get $get) => filled($get('min_order_amount'))
                            ? $t('over', ['amount' => $get('min_order_amount').' '.MoneyInput::symbol($currency)])
                            : $t('min_order_none'))
                        ->extraAttributes(['class' => 'admin-acc'])
                        ->contained(false)->collapsible()->collapsed()
                        ->schema([
                            MoneyInput::make('min_order_amount')->label($t('min_order_amount'))->hiddenLabel()->suffix(MoneyInput::symbol($currency))
                                ->helperText($t('min_order_amount_help'))->live(onBlur: true),
                        ]),
                    Section::make($t('usage_limit'))
                        ->icon(Heroicon::OutlinedUsers)
                        ->description(fn (Get $get) => filled($get('usage_limit'))
                            ? $t('usage_max', ['count' => $get('usage_limit')])
                            : $t('usage_none'))
                        ->extraAttributes(['class' => 'admin-acc admin-acc-next'])
                        ->contained(false)->collapsible()->collapsed()
                        ->schema([
                            TextInput::make('usage_limit')->label($t('usage_limit'))->hiddenLabel()->helperText($t('usage_limit_help'))->integer()->minValue(1)->live(onBlur: true),
                        ]),
                    Toggle::make('first_order_only')->label($t('first_order_only'))->helperText($t('first_order_only_help'))->live()
                        ->extraFieldWrapperAttributes(['class' => 'admin-toggle-sep admin-toggle-after-acc']),
                ]),
            Toggle::make('is_active')->label($t('is_active'))->helperText($t('is_active_help'))->default(true)
                ->extraFieldWrapperAttributes(['class' => 'admin-toggle-sep']),
        ]);
    }

    /**
     * Údaje pre náhľad kupónu: kód (alebo vzor) a zhrnutie zľavy s podmienkami.
     *
     * @return array{code: ?string, summary: ?string}
     */
    private static function previewData(Get $get): array
    {
        $t = fn (string $key, array $replace = []) => __('orders::admin.coupons.'.$key, $replace);
        $type = $get('type') instanceof CouponType ? $get('type') : CouponType::tryFrom((string) $get('type'));
        $symbol = MoneyInput::symbol(app(CurrencyContext::class)->current());
        $value = $get('value');

        $discount = match (true) {
            $type === CouponType::FreeShipping => $type->getLabel(),
            blank($value) => null,
            $type === CouponType::Percent => '−'.$value.' %',
            default => '−'.$value.' '.$symbol,
        };

        return [
            'code' => filled($get('code')) ? Coupon::normalize((string) $get('code')) : null,
            'summary' => $discount === null ? null : collect([
                $discount,
                filled($get('min_order_amount')) ? $t('over', ['amount' => $get('min_order_amount').' '.$symbol]) : null,
                $get('first_order_only') ? $t('first_order_short') : null,
                filled($get('ends_at')) ? $t('until', ['date' => Carbon::parse($get('ends_at'))->format('j. n.')]) : null,
            ])->filter()->implode(' · '),
        ];
    }

    /** Stav kupónu: aktívny, naplánovaný, vyčerpaný, skončený alebo vypnutý. */
    public static function status(Coupon $record): string
    {
        return match (true) {
            ! $record->is_active => 'inactive',
            $record->ends_at !== null && $record->ends_at->isPast() => 'ended',
            $record->starts_at !== null && $record->starts_at->isFuture() => 'scheduled',
            $record->usage_limit !== null && $record->used_count >= $record->usage_limit => 'exhausted',
            default => 'active',
        };
    }

    /**
     * Upozornenia kupónu: dochádzajú použitia (zostáva 10 % alebo menej z limitu).
     *
     * @return list<array{text: string}>
     */
    public static function warnings(Coupon $record): array
    {
        $left = $record->usage_limit !== null ? $record->usage_limit - $record->used_count : null;

        return $left !== null && $left > 0 && $left <= max(1, intdiv($record->usage_limit, 10)) && self::status($record) === 'active'
            ? [['text' => trans_choice('orders::admin.coupons.uses_left', $left, ['count' => $left, 'limit' => $record->usage_limit])]]
            : [];
    }

    /** Zľava v krátkom tvare („−10 %“, „−5,00 €“, „Doprava zdarma“). */
    private static function discountLabel(Coupon $record): string
    {
        return match ($record->type) {
            CouponType::Percent => '−'.$record->value.' %',
            CouponType::Fixed => '−'.Price::format($record->value, $record->currency),
            CouponType::FreeShipping => __('orders::admin.coupons.types_short.free_shipping'),
        };
    }

    /** Zhrnutie platnosti v zbalenom riadku („Od ihneď, bez konca“, „1. 12. – 24. 12.“). */
    private static function validitySummary(mixed $start, mixed $end): string
    {
        $date = fn (mixed $value) => filled($value) ? Carbon::parse($value)->format('j. n.') : null;
        [$from, $to] = [$date($start), $date($end)];

        return match (true) {
            $from === null && $to === null => __('orders::admin.coupons.validity_open'),
            $from !== null && $to !== null => $from.' – '.$to,
            $from !== null => __('orders::admin.coupons.from', ['date' => $from]),
            default => __('orders::admin.coupons.until', ['date' => $to]),
        };
    }

    /** Platnosť: od kedy, do kedy, skončila, alebo bez obmedzenia. */
    private static function validityLabel(Coupon $record): string
    {
        $t = fn (string $key, array $replace = []) => __('orders::admin.coupons.'.$key, $replace);
        $date = fn ($value) => $value->format('j. n.').($value->year !== now()->year ? ' '.$value->year : '');

        return match (true) {
            $record->ends_at !== null && $record->ends_at->isPast() => $t('ended_on', ['date' => $date($record->ends_at)]),
            $record->starts_at !== null && $record->starts_at->isFuture() => $t('from', ['date' => $date($record->starts_at)]),
            $record->ends_at !== null => $t('until', ['date' => $date($record->ends_at)]),
            default => $t('unlimited'),
        };
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $key) => __('orders::admin.coupons.'.$key);
        $currency = app(CurrencyContext::class)->current();

        return $table
            ->extraAttributes(['class' => 'admin-coupons-table'])
            ->columns([
                TextColumn::make('code')->label($t('coupon'))->searchable(['code', 'description'])->copyable()
                    ->fontFamily('mono')->weight('semibold')
                    // Kód s ikonou upozornenia, keď dochádzajú použitia (F-Kupony).
                    ->formatStateUsing(fn (Coupon $record) => ($warnings = self::warnings($record)) === [] ? $record->code : new HtmlString(e($record->code)
                        .'<span class="admin-inline-warn" title="'.e($warnings[0]['text']).'"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 2 20h20z"/><path d="M12 10v4M12 17h.01"/></svg></span>'))
                    ->description(fn (Coupon $record) => $record->description)
                    ->extraCellAttributes(['data-mobile' => 'hidden'])
                    ->wrap(false),
                TextColumn::make('value')->label($t('discount'))->weight('semibold')
                    ->formatStateUsing(fn (Coupon $record) => self::discountLabel($record))
                    ->extraCellAttributes(['data-mobile' => 'hidden'])
                    // Pod zľavou podmienky: minimálna objednávka a prvý nákup.
                    ->description(fn (Coupon $record) => collect([
                        $record->min_order_amount ? __('orders::admin.coupons.over', ['amount' => Price::format($record->min_order_amount, $record->currency)]) : null,
                        $record->first_order_only ? $t('first_order_short') : null,
                    ])->filter()->implode(' · ') ?: null),
                ViewColumn::make('used_count')->label($t('used'))->view('orders::filament.tables.coupon-usage')
                    ->extraCellAttributes(['data-mobile' => 'hidden']),
                TextColumn::make('ends_at')->label($t('validity'))
                    ->state(fn (Coupon $record) => self::validityLabel($record))
                    ->color(fn (Coupon $record) => self::status($record) === 'ended' ? 'gray' : null)
                    ->extraCellAttributes(['data-mobile' => 'hidden']),
                // Klik na stav prepne aktívny / vypnutý.
                TextColumn::make('is_active')->label($t('status'))->badge()
                    ->state(fn (Coupon $record) => self::status($record))
                    ->formatStateUsing(fn (string $state) => $t('statuses.'.$state))
                    ->color(fn (string $state) => match ($state) {
                        'active' => 'success',
                        'scheduled' => 'info',
                        'exhausted' => 'warning',
                        default => 'gray',
                    })
                    ->extraAttributes(['class' => 'admin-dot-badge'])
                    ->tooltip($t('toggle_hint'))
                    ->extraCellAttributes(['data-mobile' => 'hidden'])
                    ->action(fn (Coupon $record) => $record->update(['is_active' => ! $record->is_active])),
                // Telefón: dlaždica s lístkom, kód, zľava · počet použití, štítok pri inom stave ako aktívny (F-M-Kupony).
                AdminColumns::mobileRow(
                    tile: fn (Coupon $record) => ['bg' => '#eef2ff', 'fg' => '#4f46e5', 'icon' => '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 8a2 2 0 0 0 2-2h14a2 2 0 0 0 2 2v2a2 2 0 0 0 0 4v2a2 2 0 0 0-2 2H5a2 2 0 0 0-2-2v-2a2 2 0 0 0 0-4z"/><path d="M9.5 9.5v5M14.5 9.5v5"/></svg>'],
                    title: fn (Coupon $record) => $record->code,
                    meta: fn (Coupon $record) => self::discountLabel($record).' · '.__('orders::admin.coupons.times', ['count' => $record->used_count]),
                    warnings: fn (Coupon $record) => self::warnings($record),
                    badge: fn (Coupon $record) => ($status = self::status($record)) === 'active' ? null
                        : ['text' => $t('statuses.'.$status), 'tone' => match ($status) {
                            'scheduled' => 'info',
                            'exhausted' => 'warning',
                            default => 'gray',
                        }],
                )->extraCellAttributes(['class' => 'admin-mrow-cell admin-mrow-mono', 'data-mobile' => 'primary']),
            ])
            ->searchPlaceholder($t('search'))
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    DeleteAction::make(),
                ])->icon(Heroicon::EllipsisHorizontal)->color('gray'),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageCoupons::route('/')];
    }
}
