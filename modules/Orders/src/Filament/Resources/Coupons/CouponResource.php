<?php

namespace Modules\Orders\Filament\Resources\Coupons;

use App\Core\Support\CurrencyContext;
use App\Core\Support\Price;
use App\Filament\AdminGroup;
use App\Filament\Forms\MoneyInput;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Modules\Orders\CouponType;
use Modules\Orders\Filament\Resources\Coupons\Pages\ManageCoupons;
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
        $t = fn (string $key) => __('orders::admin.coupons.'.$key);
        $type = fn (Get $get) => $get('type') instanceof CouponType ? $get('type') : CouponType::tryFrom((string) $get('type'));
        $currency = app(CurrencyContext::class)->current();

        return $schema->columns(2)->components([
            TextInput::make('code')->label($t('code'))->required()->maxLength(64)
                ->default(fn () => Str::upper(Str::random(8)))
                ->unique(ignoreRecord: true)
                ->dehydrateStateUsing(fn (string $state) => Coupon::normalize($state)),
            TextInput::make('description')->label($t('description'))->helperText($t('description_help'))->maxLength(255),
            // Typ zľavy ako segmentový ovládač s krátkymi názvami.
            ToggleButtons::make('type')->label($t('type'))->grouped()->required()->default(CouponType::Percent->value)->live()
                ->options(collect(CouponType::cases())->mapWithKeys(fn (CouponType $case) => [$case->value => $t('types_short.'.$case->value)])->all()),
            TextInput::make('value')->label($t('percent'))->integer()->minValue(1)->maxValue(100)->suffix('%')->required()
                ->visible(fn (Get $get) => $type($get) === CouponType::Percent),
            MoneyInput::make('value')->label($t('amount'))->required()
                ->visible(fn (Get $get) => $type($get) === CouponType::Fixed),
            MoneyInput::make('min_order_amount')->label($t('min_order_amount'))->helperText($t('min_order_amount_help')),
            TextInput::make('usage_limit')->label($t('usage_limit'))->helperText($t('usage_limit_help'))->integer()->minValue(1),
            Toggle::make('first_order_only')->label($t('first_order_only'))->helperText($t('first_order_only_help')),
            Group::make([
                DateTimePicker::make('starts_at')->label($t('starts_at'))->seconds(false),
                DateTimePicker::make('ends_at')->label($t('ends_at'))->seconds(false)->after('starts_at'),
            ])->columns(2)->columnSpanFull()->extraAttributes(['class' => 'admin-panel-pair']),
            Toggle::make('is_active')->label($t('is_active'))->default(true),
        ]);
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
            ->columns([
                TextColumn::make('code')->label($t('coupon'))->searchable(['code', 'description'])->copyable()
                    ->fontFamily('mono')->weight('semibold')
                    ->description(fn (Coupon $record) => $record->description)
                    ->wrap(false),
                TextColumn::make('value')->label($t('discount'))->weight('semibold')
                    ->formatStateUsing(fn (Coupon $record) => match ($record->type) {
                        CouponType::Percent => '−'.$record->value.' %',
                        CouponType::Fixed => '−'.Price::format($record->value, $record->currency),
                        CouponType::FreeShipping => CouponType::FreeShipping->getLabel(),
                    })
                    // Pod zľavou podmienky: minimálna objednávka a prvý nákup.
                    ->description(fn (Coupon $record) => collect([
                        $record->min_order_amount ? __('orders::admin.coupons.over', ['amount' => Price::format($record->min_order_amount, $record->currency)]) : null,
                        $record->first_order_only ? $t('first_order_short') : null,
                    ])->filter()->implode(' · ') ?: null),
                ViewColumn::make('used_count')->label($t('used'))->view('orders::filament.tables.coupon-usage'),
                TextColumn::make('ends_at')->label($t('validity'))
                    ->state(fn (Coupon $record) => self::validityLabel($record))
                    ->color(fn (Coupon $record) => self::status($record) === 'ended' ? 'gray' : null),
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
                    ->action(fn (Coupon $record) => $record->update(['is_active' => ! $record->is_active])),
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
