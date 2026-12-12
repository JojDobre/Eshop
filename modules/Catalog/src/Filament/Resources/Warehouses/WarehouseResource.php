<?php

namespace Modules\Catalog\Filament\Resources\Warehouses;

use App\Core\Content\ShopLocales;
use App\Filament\AdminGroup;
use App\Filament\Concerns\FillsContentTranslations;
use App\Filament\Forms\TranslationFields;
use App\Filament\Tables\AdminColumns;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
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

        return $schema->columns(1)->components([
            View::make('catalog::filament.previews.warehouse-stats')->visibleOn('edit'),
            // Názov a kód v jednom riadku (1fr + 110 px), na mobile pod sebou.
            Grid::make(2)->extraAttributes(['class' => 'admin-panel-pair admin-pair-code admin-pair-stack-mobile'])->schema([
                TextInput::make('name')->label($t('name'))->placeholder($t('name_placeholder'))->required()->markAsRequired(false)->maxLength(120),
                TextInput::make('code')->label($t('code'))->placeholder($t('code_placeholder'))->maxLength(32),
            ]),
            Textarea::make('address')->label($t('address'))->placeholder($t('address_placeholder'))->rows(2)->autosize()->maxLength(500),
            Toggle::make('is_active')->label($t('is_active'))->helperText($t('is_active_help'))->default(true),
            View::make('catalog::filament.previews.warehouse-lots-link')
                ->visible(fn (string $operation) => $operation === 'edit' && class_exists(StockLotResource::class) && StockLotResource::canAccess()),
            TranslationFields::rows('name', fn (string $name) => TextInput::make($name)->maxLength(120), collapsed: true)
                // Pri pridávaní skladu návrh riadok prekladov neukazuje (názov sa prekladá až po uložení).
                ->visible(fn (string $operation): bool => $operation === 'edit' && app(ShopLocales::class)->isMultilingual()),
        ]);
    }

    /** „1 104“ – tisíce oddelené medzerou ako v návrhu. */
    public static function formatPieces(int $pieces): string
    {
        return number_format($pieces, 0, ',', ' ');
    }

    /**
     * Upozornenia skladu: prázdny a vypnutý, bez adresy.
     *
     * @return list<array{text: string}>
     */
    public static function warnings(Warehouse $record): array
    {
        $t = fn (string $key) => __('catalog::admin.warehouse.'.$key);

        return [
            ...(! $record->is_active && (int) $record->lots_sum_quantity <= 0 ? [['text' => $t('empty_inactive_warning')]] : []),
            ...(blank($record->address) ? [['text' => $t('no_address_warning')]] : []),
        ];
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $key) => __('catalog::admin.warehouse.'.$key);
        // Aktívny sklad má fialovú dlaždicu, vypnutý sivú (F-Sklady).
        $tone = fn (Warehouse $record) => $record->is_active ? ['bg' => '#eef2ff', 'fg' => '#4f46e5'] : ['bg' => '#f3f4f6', 'fg' => '#4b5563'];
        $pieces = fn (Warehouse $record) => __('catalog::admin.warehouse.pieces', ['count' => self::formatPieces((int) $record->lots_sum_quantity)]);

        return $table
            ->modifyQueryUsing(fn ($query) => $query->withSum('lots', 'quantity')
                ->withCount(['lots' => fn ($lots) => $lots->where('quantity', '>', 0)]))
            ->columns([
                // Dlaždica s iniciálami, názov s ikonou upozornenia a adresa pod ním.
                TextColumn::make('name')->label($t('column_name'))->searchable()
                    ->formatStateUsing(function (Warehouse $record) use ($t, $tone) {
                        $colors = $tone($record);
                        $warnings = self::warnings($record);
                        $warning = $warnings === [] ? '' : '<span class="admin-inline-warn" title="'.e(collect($warnings)->pluck('text')->implode(' · ')).'">'
                            .'<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 2 20h20z"/><path d="M12 10v4M12 17h.01"/></svg></span>';

                        return new HtmlString('<span class="admin-initials-name"><span class="admin-initials-tile" style="background:'.$colors['bg'].';color:'.$colors['fg'].'">'
                            .e(filled($record->code) ? mb_strtoupper(mb_substr((string) $record->code, 0, 2)) : AdminColumns::initials($record->name)).'</span><span class="admin-initials-text">'
                            .'<span class="admin-initials-title">'.e($record->name).$warning.'</span>'
                            .'<span class="admin-initials-meta">'.e($record->address ?: $t('no_address')).'</span></span></span>');
                    })
                    ->extraCellAttributes(['data-mobile' => 'hidden']),
                TextColumn::make('lots_sum_quantity')->label($t('in_stock'))
                    ->formatStateUsing(fn ($state, Warehouse $record) => $pieces($record))
                    ->default(0)
                    ->weight(fn ($state) => (int) $state > 0 ? 'bold' : null)
                    ->color(fn ($state) => (int) $state > 0 ? null : 'gray')
                    ->extraCellAttributes(['class' => 'admin-wh-stock', 'data-mobile' => 'hidden'])
                    ->width('8.375rem'),
                TextColumn::make('lots_count')->label($t('lots'))
                    ->extraCellAttributes(['class' => 'admin-wh-lots', 'data-mobile' => 'hidden'])
                    ->width('6.5rem')->visibleFrom('xl'),
                // Klik na stav ho prepne (aktívny / vypnutý).
                TextColumn::make('is_active')->label($t('status'))->badge()
                    ->formatStateUsing(fn (bool $state) => $state ? $t('active') : $t('inactive'))
                    ->color(fn (bool $state) => $state ? 'success' : 'gray')
                    ->extraAttributes(['class' => 'admin-dot-badge'])
                    ->extraCellAttributes(['data-mobile' => 'hidden'])
                    ->width('7.125rem')
                    ->action(fn (Warehouse $record) => $record->update(['is_active' => ! $record->is_active])),
                AdminColumns::mobileRow(
                    tile: fn (Warehouse $record) => [...$tone($record), 'text' => filled($record->code) ? mb_strtoupper(mb_substr((string) $record->code, 0, 2)) : AdminColumns::initials($record->name)],
                    title: fn (Warehouse $record) => $record->name,
                    meta: fn (Warehouse $record) => (int) $record->lots_sum_quantity.' '.__('catalog::admin.warehouse.pieces_short')
                        .' · '.trans_choice('catalog::admin.warehouse.lots_count', (int) $record->lots_count, ['count' => (int) $record->lots_count]),
                    warnings: fn (Warehouse $record) => self::warnings($record),
                ),
            ])
            ->searchPlaceholder($t('search'))
            ->reorderable('position')
            ->recordActions([
                ActionGroup::make([
                    ActionGroup::make([
                        EditAction::make()->icon(Heroicon::OutlinedPencilSquare)->color('gray')
                            ->mutateRecordDataUsing(fn (array $data, Warehouse $record) => FillsContentTranslations::contentTranslationsForForm($record, $data)),
                        Action::make('showLots')->label($t('lots_link'))->icon(Heroicon::OutlinedCube)->color('gray')
                            ->visible(fn () => class_exists(StockLotResource::class) && StockLotResource::canAccess())
                            ->url(fn (Warehouse $record) => StockLotResource::getUrl('index', ['filters' => ['warehouse_id' => ['value' => $record->getKey()]]])),
                    ])->dropdown(false),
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
