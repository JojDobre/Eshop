<?php

namespace App\Filament\Resources\Markets;

use App\Core\Support\Currencies;
use App\Filament\AdminGroup;
use App\Filament\Resources\Markets\Pages\ManageMarkets;
use App\Models\Market;
use App\Settings\GeneralSettings;
use BackedEnum;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Trhy: krajiny s vlastným jazykom, menou, cenami a adresou.
 */
class MarketResource extends Resource
{
    protected static ?string $model = Market::class;

    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeEuropeAfrica;

    protected static ?int $navigationSort = 11;

    protected static ?string $slug = 'settings/markets';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminGroup::Settings;
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.markets.nav');
    }

    public static function getModelLabel(): string
    {
        return __('admin.markets.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.markets.plural');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('settings.manage') ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        $t = fn (string $key) => __('admin.markets.'.$key);
        $isDefault = fn (?Market $record) => (bool) $record?->is_default;

        return $schema->columns(1)->components([
            Section::make($t('section_basic'))->columns(['default' => 1, 'sm' => 2])->schema([
                TextInput::make('name')->label($t('name'))->helperText($t('name_help'))->required()->maxLength(100),
                TextInput::make('url_code')->label($t('url_code'))->helperText($t('url_code_help'))
                    ->prefix('/')->maxLength(5)
                    ->required(fn (?Market $record) => ! $isDefault($record))
                    ->hidden($isDefault)
                    ->regex(Market::URL_CODE_PATTERN)
                    ->validationMessages(['regex' => $t('url_code_invalid')])
                    ->unique(ignoreRecord: true)
                    ->dehydrateStateUsing(fn (?string $state) => $state === null ? null : strtolower(trim($state))),
                Select::make('locale')->label($t('locale'))->required()->native(false)->live()
                    ->options(config('eshop.content_locales'))
                    ->default(fn () => app(GeneralSettings::class)->default_locale)
                    ->disabled($isDefault)->dehydrated(fn (?Market $record) => ! $isDefault($record))
                    ->helperText(fn (?Market $record) => $isDefault($record) ? $t('default_help') : null),
                Select::make('currency')->label($t('currency'))->required()->native(false)->live()
                    ->options(collect(config('eshop.currencies'))->mapWithKeys(fn ($symbol, $code) => [$code => "{$code} ({$symbol})"])->all())
                    ->default(fn () => app(GeneralSettings::class)->default_currency)
                    ->helperText(fn (?Market $record) => $isDefault($record) ? $t('default_help') : $t('currency_help'))
                    ->disabled($isDefault)->dehydrated(fn (?Market $record) => ! $isDefault($record))
                    ->rule(fn () => function (string $attribute, mixed $value, Closure $fail) use ($t): void {
                        if (is_string($value) && ! app(Currencies::class)->hasRate($value)) {
                            $fail(str_replace(':currency', $value, $t('currency_no_rate')));
                        }
                    }),
                Select::make('locales')->label($t('locales'))->helperText($t('locales_help'))
                    ->multiple()->native(false)
                    ->options(fn (Get $get, ?Market $record) => collect(config('eshop.content_locales'))->except($record?->is_default ? $record->locale : $get('locale'))->all())
                    ->dehydrateStateUsing(fn (?array $state, Get $get, ?Market $record) => array_values(array_diff($state ?? [], [$record?->is_default ? $record->locale : $get('locale')]))),
                Select::make('currencies')->label($t('currencies'))->helperText($t('currencies_help'))
                    ->multiple()->native(false)
                    ->options(fn (Get $get, ?Market $record) => collect(config('eshop.currencies'))
                        ->filter(fn ($symbol, $code) => app(Currencies::class)->hasRate($code))
                        ->except($record?->is_default ? $record->currency : $get('currency'))
                        ->mapWithKeys(fn ($symbol, $code) => [$code => "{$code} ({$symbol})"])->all())
                    ->dehydrateStateUsing(fn (?array $state, Get $get, ?Market $record) => array_values(array_diff($state ?? [], [$record?->is_default ? $record->currency : $get('currency')]))),
                Select::make('countries')->label($t('countries'))->helperText($t('countries_help'))
                    ->multiple()->searchable()->native(false)->columnSpanFull()
                    ->options(fn () => collect(config('eshop.countries'))->mapWithKeys(fn ($code) => [$code => __('countries.'.$code)])->all()),
            ]),
            Section::make($t('section_prices'))->columns(['default' => 1, 'sm' => 2])->schema([
                TextInput::make('price_adjustment')->label($t('price_adjustment'))->helperText($t('price_adjustment_help'))
                    ->numeric()->minValue(-90)->maxValue(500)->step(0.01)->suffix('%')->default(0),
                TextInput::make('position')->label($t('position'))->numeric()->integer()->minValue(0)->default(0),
                Toggle::make('is_active')->label($t('is_active'))->default(true)
                    ->hidden($isDefault),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $key) => __('admin.markets.'.$key);

        return $table
            ->modifyQueryUsing(fn ($query) => $query->ordered())
            ->description($t('intro'))
            ->columns([
                TextColumn::make('name')->label($t('name'))->weight('medium')
                    ->description(fn (Market $record) => $record->is_default ? $t('default_badge') : null),
                TextColumn::make('url_code')->label($t('url_code'))
                    ->state(fn (Market $record) => $record->is_default ? $t('no_prefix') : '/'.$record->url_code.'/'),
                TextColumn::make('locale')->label($t('locale'))
                    ->state(fn (Market $record) => collect($record->localeList())->map(fn (string $locale) => config('eshop.content_locales.'.$locale, strtoupper($locale)))->implode(', '))
                    ->wrap(),
                TextColumn::make('currency')->label($t('currency'))->badge()->color('gray')
                    ->state(fn (Market $record) => $record->currencyList()),
                TextColumn::make('countries')->label($t('countries'))
                    ->state(fn (Market $record) => $record->countryCodes() === [] ? $t('all_countries') : implode(', ', $record->countryCodes()))
                    ->wrap(),
                TextColumn::make('price_adjustment')->label($t('price_adjustment'))
                    ->formatStateUsing(fn ($state) => (float) $state === 0.0 ? '—' : sprintf('%+g %%', (float) $state)),
                IconColumn::make('is_active')->label($t('is_active'))->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->hidden(fn (Market $record) => $record->is_default),
            ])
            ->paginated(false);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageMarkets::route('/'),
        ];
    }
}
