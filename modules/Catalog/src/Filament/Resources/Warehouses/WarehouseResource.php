<?php

namespace Modules\Catalog\Filament\Resources\Warehouses;

use App\Filament\AdminGroup;
use App\Filament\Concerns\FillsContentTranslations;
use App\Filament\Forms\TranslationFields;
use App\Filament\Tables\AdminColumns;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Table;
use Modules\Catalog\CatalogFeatures;
use Modules\Catalog\Filament\Resources\StockLots\StockLotResource;
use Modules\Catalog\Filament\Resources\Warehouses\Pages\ManageWarehouses;
use Modules\Catalog\Models\Warehouse;
use UnitEnum;

class WarehouseResource extends Resource
{
    protected static ?string $model = Warehouse::class;

    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static ?int $navigationSort = 40;

    protected static ?string $slug = 'warehouses';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminGroup::Catalog;
    }

    public static function getModelLabel(): string
    {
        return __('catalog::admin.warehouse.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('catalog::admin.warehouse.plural');
    }

    public static function canAccess(): bool
    {
        return CatalogFeatures::enabled('warehouses') && (auth()->user()?->can('catalog.manage') ?? false);
    }

    public static function form(Schema $schema): Schema
    {
        $t = fn (string $key) => __('catalog::admin.warehouse.'.$key);

        return $schema->columns(2)->components([
            TextInput::make('name')->label($t('name'))->required()->maxLength(120),
            TextInput::make('code')->label($t('code'))->maxLength(32),
            Textarea::make('address')->label($t('address'))->rows(2)->maxLength(500)->columnSpanFull(),
            Toggle::make('is_active')->label($t('is_active'))->helperText($t('is_active_help'))->default(true),
            TranslationFields::section([
                'name' => fn (string $name) => TextInput::make($name)->label($t('name'))->maxLength(120),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $key) => __('catalog::admin.warehouse.'.$key);

        return $table
            ->modifyQueryUsing(fn ($query) => $query->withSum('lots', 'quantity')
                ->withCount(['lots' => fn ($lots) => $lots->where('quantity', '>', 0)]))
            ->columns([
                ViewColumn::make('avatar')->label('')->view('filament.tables.initials')->width('1%'),
                TextColumn::make('name')->label($t('name'))->weight('semibold')->searchable()
                    ->description(fn (Warehouse $record) => collect([$record->code, $record->address ?: $t('no_address')])->filter()->implode(' · ')),
                TextColumn::make('lots_sum_quantity')->label($t('stock'))->weight('semibold')
                    ->formatStateUsing(fn ($state) => __('catalog::admin.warehouse.pieces', ['count' => (int) $state]))
                    ->default(0)->color(fn ($state) => (int) $state > 0 ? null : 'gray'),
                TextColumn::make('lots_count')->label($t('lots'))->color(fn ($state) => (int) $state > 0 ? null : 'gray'),
                // Klik na stav ho prepne (aktívny / vypnutý).
                TextColumn::make('is_active')->label($t('status'))->badge()
                    ->formatStateUsing(fn (bool $state) => $state ? $t('active') : $t('inactive'))
                    ->color(fn (bool $state) => $state ? 'success' : 'gray')
                    ->extraAttributes(['class' => 'admin-dot-badge'])
                    ->action(fn (Warehouse $record) => $record->update(['is_active' => ! $record->is_active])),
                AdminColumns::warnings(fn (Warehouse $record) => blank($record->address) ? [['text' => $t('no_address_warning')]] : []),
            ])
            ->searchPlaceholder($t('search'))
            ->defaultSort('position')
            ->reorderable('position')
            ->recordActions([
                ActionGroup::make([
                    EditAction::make()->mutateRecordDataUsing(fn (array $data, Warehouse $record) => FillsContentTranslations::contentTranslationsForForm($record, $data)),
                    // Sklad so zásobami sa nedá zmazať (najprv presun alebo odpis).
                    DeleteAction::make()->hidden(fn (Warehouse $record) => $record->lots()->where('quantity', '!=', 0)->exists() || Warehouse::query()->count() === 1),
                ])->icon(Heroicon::EllipsisHorizontal)->color('gray'),
            ])
            ->paginated(false);
    }

    public static function getPages(): array
    {
        return ['index' => ManageWarehouses::route('/')];
    }

    /** V menu pod položkou „StockLotResource“ (zobrazí sa po jej otvorení), aby bolo hlavné menu krátke. */
    public static function getNavigationParentItem(): ?string
    {
        // Ak modul s nadradenou položkou nie je zapnutý alebo prístupný, položka ostane samostatná.
        return class_exists(StockLotResource::class) && StockLotResource::canAccess() ? StockLotResource::getNavigationLabel() : null;
    }
}
