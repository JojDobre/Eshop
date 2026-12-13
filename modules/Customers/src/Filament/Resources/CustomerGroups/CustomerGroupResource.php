<?php

namespace Modules\Customers\Filament\Resources\CustomerGroups;

use App\Filament\AdminGroup;
use App\Filament\Concerns\FillsContentTranslations;
use App\Filament\Forms\TranslationFields;
use App\Filament\Tables\AdminColumns;
use App\Models\CustomerGroup;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Modules\Customers\CustomerSettings;
use Modules\Customers\Filament\Resources\CustomerGroups\Pages\ManageCustomerGroups;
use Modules\Customers\Filament\Resources\Customers\CustomerResource;
use UnitEnum;

class CustomerGroupResource extends Resource
{
    protected static ?string $model = CustomerGroup::class;

    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 12;

    protected static ?string $slug = 'customer-groups';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminGroup::Sales;
    }

    public static function getModelLabel(): string
    {
        return __('customers::admin.groups.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('customers::admin.groups.plural');
    }

    public static function canAccess(): bool
    {
        return CustomerSettings::groupsEnabled() && (auth()->user()?->can('customers.manage') ?? false);
    }

    public static function form(Schema $schema): Schema
    {
        $t = fn (string $key) => __('customers::admin.groups.'.$key);

        return $schema->components([
            // Názov a kód v jednom riadku (F-Skupiny-zakaznikov), na mobile pod sebou.
            Grid::make(2)->extraAttributes(['class' => 'admin-panel-pair admin-pair-code admin-pair-stack-mobile'])->schema([
                TextInput::make('name')->label($t('name'))->placeholder($t('name_placeholder'))->required()->markAsRequired(false)->maxLength(120)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn ($state, $set, $get) => blank($get('code')) ? $set('code', Str::slug((string) $state, '_')) : null),
                TextInput::make('code')->label($t('code'))->placeholder($t('code_placeholder'))->required()->markAsRequired(false)->maxLength(32)
                    ->alphaDash()->unique(ignoreRecord: true),
            ]),
            TextInput::make('discount_percent')->label($t('discount_percent'))->helperText($t('discount_percent_help'))->placeholder('0')
                ->numeric()->minValue(0)->maxValue(100)->step(0.01)->suffix('%')
                ->dehydrateStateUsing(fn ($state) => filled($state) ? $state : 0)
                ->extraFieldWrapperAttributes(['class' => 'admin-field-narrow']),
            Toggle::make('prices_without_vat')->label($t('prices_without_vat'))->helperText($t('prices_without_vat_help')),
            Toggle::make('is_default')->label($t('is_default'))->helperText($t('is_default_help')),
            TranslationFields::section([
                'name' => fn (string $name) => TextInput::make($name)->label($t('name'))->maxLength(120),
            ], collapsedRow: true),
        ]);
    }

    /** Zľava v krátkom tvare („−5 %“) alebo pomlčka. */
    private static function discountLabel(mixed $value): ?string
    {
        return (float) $value > 0 ? '−'.rtrim(rtrim(number_format((float) $value, 2, ',', ''), '0'), ',').' %' : null;
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $key) => __('customers::admin.groups.'.$key);
        $customers = fn (CustomerGroup $record) => trans_choice('customers::admin.groups.customers_count', (int) $record->customers_count, ['count' => Number::format((int) $record->customers_count)]);

        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('customers'))
            ->columns([
                AdminColumns::dragHandle(),
                AdminColumns::iconTile(Heroicon::OutlinedUsers)->extraCellAttributes(['data-mobile' => 'hidden']),
                TextColumn::make('name')->label($t('group'))->weight('semibold')->searchable()
                    ->formatStateUsing(fn (?string $state, CustomerGroup $record) => new HtmlString(e($state).($record->is_default ? ' <span class="admin-chip">'.e($t('default_badge')).'</span>' : '')))
                    ->description(fn (CustomerGroup $record) => filled($record->code) ? $t('code_short').' '.$record->code : null)
                    ->extraCellAttributes(['data-mobile' => 'hidden']),
                TextColumn::make('discount_percent')->label($t('discount_short'))->weight('semibold')
                    ->formatStateUsing(fn ($state) => self::discountLabel($state) ?? '—')
                    ->extraCellAttributes(['class' => 'admin-group-cell', 'data-mobile' => 'hidden'])->width('5.875rem'),
                TextColumn::make('prices_without_vat')->label($t('prices'))
                    ->formatStateUsing(fn (bool $state) => $state ? $t('without_vat') : $t('with_vat'))
                    ->extraCellAttributes(['class' => 'admin-group-cell admin-group-prices', 'data-mobile' => 'hidden'])->width('7.75rem'),
                TextColumn::make('customers_count')->label($t('customers'))->numeric()
                    ->extraCellAttributes(['class' => 'admin-group-cell', 'data-mobile' => 'hidden'])->width('8.75rem'),
                // Telefón: dlaždica, názov, zľava · počet zákazníkov (F-M-SkupinyZakaznikov).
                AdminColumns::mobileRow(
                    tile: fn (CustomerGroup $record) => ['bg' => '#eef2ff', 'fg' => '#4f46e5', 'icon' => \Filament\Support\generate_icon_html(Heroicon::OutlinedUsers)?->toHtml()],
                    title: fn (CustomerGroup $record) => $record->name,
                    meta: fn (CustomerGroup $record) => collect([self::discountLabel($record->discount_percent), $customers($record)])->filter()->implode(' · '),
                ),
            ])
            ->extraAttributes(['class' => 'admin-groups-table'])
            ->searchPlaceholder($t('search'))
            ->defaultSort('position')
            ->reorderable('position')
            ->recordActions([
                ActionGroup::make([
                    EditAction::make()->mutateRecordDataUsing(fn (array $data, CustomerGroup $record) => FillsContentTranslations::contentTranslationsForForm($record, $data)),
                    // Zákazníci zmazanej skupiny dostanú predvolenú skupinu, ceny pre skupinu sa zmažú.
                    DeleteAction::make(),
                ])->icon(Heroicon::EllipsisHorizontal)->color('gray'),
            ])
            ->paginated(false);
    }

    public static function getPages(): array
    {
        return ['index' => ManageCustomerGroups::route('/')];
    }

    /** V menu sa nezobrazuje: otvára sa z tlačidla „Nastavenia“ v zozname zákazníkov (F-Zakaznici). */
    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    /** V menu pod položkou „CustomerResource“ (zobrazí sa po jej otvorení), aby bolo hlavné menu krátke. */
    public static function getNavigationParentItem(): ?string
    {
        return CustomerResource::getNavigationLabel();
    }
}
