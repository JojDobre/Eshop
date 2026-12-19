<?php

namespace Modules\Shipping\Filament\Resources\ShippingMethods;

use App\Core\Support\Currencies;
use App\Core\Support\Price;
use App\Filament\AdminGroup;
use App\Filament\Forms\MoneyInput;
use App\Filament\Settings\InSettingsHub;
use App\Filament\Settings\SettingsSection;
use App\Filament\Settings\SettingsStatus;
use App\Filament\Settings\SettingsTile;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Modules\Catalog\Models\Category;
use Modules\Catalog\Models\ProductType;
use Modules\Shipping\Carriers\CarrierRegistry;
use Modules\Shipping\Carriers\ShippingCarrier;
use Modules\Shipping\Filament\Resources\ShippingMethods\Pages\CreateShippingMethod;
use Modules\Shipping\Filament\Resources\ShippingMethods\Pages\EditShippingMethod;
use Modules\Shipping\Filament\Resources\ShippingMethods\Pages\ListShippingMethods;
use Modules\Shipping\Models\ShippingMethod;
use Modules\Shipping\ShippingType;
use UnitEnum;

class ShippingMethodResource extends Resource implements SettingsTile
{
    use InSettingsHub;

    protected static ?string $model = ShippingMethod::class;

    // Slovenčina a čeština nepíšu názvy veľkými začiatočnými písmenami každého slova.
    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static ?int $navigationSort = 50;

    protected static ?string $slug = 'settings/shipping';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminGroup::Settings;
    }

    public static function getNavigationLabel(): string
    {
        return __('shipping::admin.navigation');
    }

    public static function getModelLabel(): string
    {
        return __('shipping::admin.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('shipping::admin.plural');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('shipping.manage') ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        $t = fn (string $key) => __('shipping::admin.'.$key);

        // Hlavné údaje a ceny vľavo, kuriér a obmedzenia v bočnom stĺpci vpravo (ako detail v návrhu).
        return $schema->columns(['default' => 1, 'lg' => 3])->components([
            Section::make()->columns(2)->columnSpan(['default' => 1, 'lg' => 2])->schema([
                TextInput::make('name')->label($t('name'))->required()->maxLength(120),
                Select::make('type')->label($t('type'))->options(ShippingType::class)->required()->live()->native(false),
                Textarea::make('description')->label($t('description'))->helperText($t('description_help'))
                    ->rows(2)->maxLength(300)->columnSpanFull(),
                TextInput::make('delivery_time')->label($t('delivery_time'))->helperText($t('delivery_time_help'))->maxLength(80),
                Textarea::make('pickup_details')->label($t('pickup_details'))->helperText($t('pickup_details_help'))
                    ->rows(3)->maxLength(500)->columnSpanFull()
                    ->visible(fn (Get $get) => $get('type') === ShippingType::Pickup || $get('type') === ShippingType::Pickup->value),
                MoneyInput::make('price')->label($t('price'))->required()->default(0),
                MoneyInput::make('free_from')->label($t('free_from'))->helperText($t('free_from_help')),
                Repeater::make('weight_rates')->label($t('weight_rates'))->helperText($t('weight_rates_help'))
                    ->schema([
                        TextInput::make('up_to')->label($t('up_to'))->required()->rule('regex:/^\d+([.,]\d{1,3})?$/')->suffix('kg')
                            ->formatStateUsing(fn ($state) => is_numeric($state) ? rtrim(rtrim(number_format($state / 1000, 3, '.', ''), '0'), '.') : $state)
                            ->dehydrateStateUsing(fn ($state) => (int) round((float) str_replace(',', '.', (string) $state) * 1000)),
                        MoneyInput::make('price')->label($t('price'))->required(),
                    ])
                    ->columns(2)->defaultItems(0)->addActionLabel($t('add_weight_rate'))->columnSpanFull(),
                Select::make('countries')->label($t('restrictions.countries'))->helperText($t('restrictions.countries_help'))
                    ->multiple()->searchable()->columnSpanFull()
                    ->options(fn () => collect(config('eshop.countries'))->mapWithKeys(fn (string $code) => [$code => __('countries.'.$code)])->all())
                    ->visible(fn (Get $get) => in_array(self::type($get), [ShippingType::Delivery, ShippingType::PickupPoint], true)),
                // Ceny podľa krajiny doručenia (každý riadok: krajiny, mena, cena, doprava zadarmo od).
                Repeater::make('country_rates')->label($t('country_rates'))->helperText($t('country_rates_help'))
                    ->schema([
                        Select::make('countries')->label($t('rate_countries'))->required()->multiple()->searchable()->native(false)
                            ->options(fn () => collect(config('eshop.countries'))->mapWithKeys(fn (string $code) => [$code => __('countries.'.$code)])->all())
                            ->columnSpanFull(),
                        Select::make('currency')->label($t('rate_currency'))->required()->live()->native(false)->selectablePlaceholder(false)
                            ->options(fn () => self::rateCurrencies())
                            ->default(fn () => app(Currencies::class)->default()),
                        self::rateMoney('price')->label($t('rate_price'))->required(),
                        self::rateMoney('free_from')->label($t('rate_free_from')),
                    ])
                    ->columns(3)->defaultItems(0)->addActionLabel($t('add_country_rate'))->columnSpanFull()
                    ->visible(fn (Get $get) => self::type($get) !== ShippingType::None && self::type($get) !== ShippingType::Pickup),
                // Ceny v ďalších menách (nepovinné, inak prepočet kurzom).
                Fieldset::make(__('admin.currencies.other_prices'))
                    ->visible(fn () => app(Currencies::class)->isMulticurrency())
                    ->columnSpanFull()
                    ->schema(fn () => collect(app(Currencies::class)->enabled())->skip(1)->flatMap(fn (string $code) => [
                        MoneyInput::make("currency_prices.{$code}.price", $code)->label(__('admin.currencies.price_in', ['currency' => $code]))
                            ->helperText(__('admin.currencies.other_prices_help')),
                        MoneyInput::make("currency_prices.{$code}.free_from", $code)->label(__('admin.currencies.free_from_in', ['currency' => $code])),
                    ])->values()->all()),
                TextInput::make('position')->label($t('position'))->integer()->default(0)->minValue(0),
                Toggle::make('is_active')->label($t('is_active'))->default(true)->inline(false),
            ]),
            Group::make([
                // Kuriér: vytváranie zásielok, štítky, sledovanie a výdajné miesta.
                Section::make($t('carriers.section'))->description($t('carriers.section_help'))->columns(1)->schema([
                    Select::make('carrier')->label($t('carriers.carrier'))->placeholder($t('carriers.none'))
                        ->options(fn (Get $get) => collect(app(CarrierRegistry::class)->all())
                            ->filter(fn (ShippingCarrier $carrier) => ($type = self::type($get)) === null || $carrier->supports($type))
                            ->map(fn (ShippingCarrier $carrier) => $carrier->label())->all())
                        ->live()->native(false)
                        ->required(fn (Get $get) => self::type($get) === ShippingType::PickupPoint),
                    Group::make(fn (Get $get) => app(CarrierRegistry::class)->find($get('carrier'))?->methodFields() ?? [])
                        ->statePath('carrier_options')->columns(1)->columnSpanFull(),
                ])->visible(fn (Get $get) => self::type($get) !== ShippingType::None),
                Section::make($t('restrictions.section'))->columns(1)->schema([
                    MoneyInput::make('cost')->label($t('restrictions.cost'))->helperText($t('restrictions.cost_help'))->columnSpanFull(),
                    MoneyInput::make('min_order')->label($t('restrictions.min_order'))->helperText($t('restrictions.min_order_help')),
                    MoneyInput::make('max_order')->label($t('restrictions.max_order')),
                    TagsInput::make('zip_prefixes')->label($t('restrictions.zip_prefixes'))->helperText($t('restrictions.zip_prefixes_help'))
                        ->visible(fn (Get $get) => self::type($get) === ShippingType::Delivery)->columnSpanFull(),
                    Select::make('excluded_product_type_ids')->label($t('restrictions.excluded_types'))->helperText($t('restrictions.excluded_types_help'))->columnSpanFull()
                        ->multiple()->options(fn () => class_exists(ProductType::class)
                            ? ProductType::query()->orderBy('position')->get()->mapWithKeys(fn ($type) => [$type->id => $type->name])->all() : []),
                    Select::make('excluded_category_ids')->label($t('restrictions.excluded_categories'))->helperText($t('restrictions.excluded_categories_help'))->columnSpanFull()
                        ->multiple()->searchable()->options(fn () => class_exists(Category::class)
                            ? Category::query()->with('parent.parent')->get()->mapWithKeys(fn ($category) => [$category->id => $category->pathName()])->sort()->all() : []),
                ]),
            ])->columnSpan(1),
        ]);
    }

    /**
     * Meny, v ktorých sa dá zadať cena pre krajinu (predvolená a meny s kurzom).
     *
     * @return array<string, string>
     */
    private static function rateCurrencies(): array
    {
        $currencies = app(Currencies::class);

        return collect(config('eshop.currencies'))->keys()
            ->filter(fn (string $code) => $currencies->hasRate($code))
            ->mapWithKeys(fn (string $code) => [$code => $code])->all();
    }

    /** Suma v mene riadku ceny pre krajinu (zobrazí desatinné číslo, uloží najmenšie jednotky). */
    private static function rateMoney(string $name): TextInput
    {
        $currency = fn (Get $get) => (string) ($get('currency') ?: app(Currencies::class)->default());

        return TextInput::make($name)
            ->rule(MoneyInput::RULE)->inputMode('decimal')
            ->suffix($currency)
            ->formatStateUsing(fn ($state, Get $get) => is_numeric($state) ? Price::toDecimal((int) $state, $currency($get)) : $state)
            ->dehydrateStateUsing(fn ($state, Get $get) => filled($state) ? Price::toMinor((string) $state, $currency($get)) : null);
    }

    private static function type(Get $get): ?ShippingType
    {
        $type = $get('type');

        return $type instanceof ShippingType ? $type : ShippingType::tryFrom((string) $type);
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $key) => __('shipping::admin.'.$key);

        return $table
            ->columns([
                TextColumn::make('name')->label($t('name'))->description(fn (ShippingMethod $record) => $record->description),
                TextColumn::make('type')->label($t('type'))->badge()->color('gray'),
                TextColumn::make('carrier')->label($t('carriers.carrier'))->placeholder('—')
                    ->formatStateUsing(fn (?string $state) => app(CarrierRegistry::class)->find($state)?->label() ?? $state),
                TextColumn::make('price')->label($t('price'))
                    ->formatStateUsing(fn (ShippingMethod $record) => Price::format($record->price, $record->currency)),
                TextColumn::make('free_from')->label($t('free_from_short'))->placeholder('—')
                    ->formatStateUsing(fn (ShippingMethod $record) => $record->free_from === null ? null : Price::format($record->free_from, $record->currency)),
                ToggleColumn::make('is_active')->label($t('is_active')),
            ])
            ->defaultSort('position')
            ->reorderable('position')
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    DeleteAction::make(),
                ])->icon(Heroicon::EllipsisHorizontal)->color('gray'),
            ])
            ->paginated(false);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListShippingMethods::route('/'),
            'create' => CreateShippingMethod::route('/create'),
            'edit' => EditShippingMethod::route('/{record}/edit'),
        ];
    }

    public static function settingsSection(): SettingsSection
    {
        return SettingsSection::Sales;
    }

    protected static function settingsLangKey(): string
    {
        return 'shipping::admin.settings_tiles.shipping';
    }

    public static function settingsStatus(): ?SettingsStatus
    {
        $count = ShippingMethod::query()->where('is_active', true)->count();

        return $count === 0 ? SettingsStatus::missing(__('admin.settings_hub.status.none_active')) : SettingsStatus::ok(trans_choice('admin.settings_hub.status.active_count', $count, ['count' => $count]));
    }
}
