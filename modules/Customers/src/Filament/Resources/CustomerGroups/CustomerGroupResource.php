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
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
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

        return $schema->columns(2)->components([
            TextInput::make('name')->label($t('name'))->required()->maxLength(120)
                ->live(onBlur: true)
                ->afterStateUpdated(fn ($state, $set, $get) => blank($get('code')) ? $set('code', Str::slug((string) $state, '_')) : null),
            TextInput::make('code')->label($t('code'))->helperText($t('code_help'))->required()->maxLength(32)
                ->alphaDash()->unique(ignoreRecord: true),
            TextInput::make('discount_percent')->label($t('discount_percent'))->helperText($t('discount_percent_help'))
                ->numeric()->minValue(0)->maxValue(100)->step(0.01)->suffix('%')->default(0),
            Toggle::make('prices_without_vat')->label($t('prices_without_vat'))->helperText($t('prices_without_vat_help')),
            Toggle::make('is_default')->label($t('is_default'))->helperText($t('is_default_help')),
            TranslationFields::section([
                'name' => fn (string $name) => TextInput::make($name)->label($t('name'))->maxLength(120),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $key) => __('customers::admin.groups.'.$key);

        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('customers'))
            ->columns([
                AdminColumns::iconTile(Heroicon::OutlinedUserGroup),
                TextColumn::make('name')->label($t('name'))->weight('semibold')->searchable()
                    ->formatStateUsing(fn (?string $state, CustomerGroup $record) => new HtmlString(e($state).($record->is_default ? ' <span class="admin-chip">'.e($t('default_badge')).'</span>' : '')))
                    ->description(fn (CustomerGroup $record) => filled($record->code) ? $t('code_short').' '.$record->code : null),
                TextColumn::make('discount_percent')->label($t('discount_short'))->weight('semibold')
                    ->formatStateUsing(fn ($state) => (float) $state > 0 ? '−'.rtrim(rtrim(number_format((float) $state, 2, ',', ''), '0'), ',').' %' : '—'),
                TextColumn::make('prices_without_vat')->label($t('prices'))
                    ->formatStateUsing(fn (bool $state) => $state ? $t('without_vat') : $t('with_vat')),
                TextColumn::make('customers_count')->label($t('customers'))->sortable(),
            ])
            ->searchPlaceholder($t('search'))
            ->defaultSort('position')
            ->reorderable('position')
            ->description($t('help'))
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

    /** V menu pod položkou „CustomerResource“ (zobrazí sa po jej otvorení), aby bolo hlavné menu krátke. */
    public static function getNavigationParentItem(): ?string
    {
        return CustomerResource::getNavigationLabel();
    }
}
