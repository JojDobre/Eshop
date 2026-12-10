<?php

namespace Modules\Catalog\Filament\Resources\ProductTypes;

use App\Filament\AdminGroup;
use App\Filament\Forms\TranslationFields;
use App\Filament\Tables\AdminColumns;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Catalog\CatalogFeatures;
use Modules\Catalog\CustomFields\CustomField;
use Modules\Catalog\Filament\Resources\Products\ProductResource;
use Modules\Catalog\Filament\Resources\ProductTypes\Pages\ManageProductTypes;
use Modules\Catalog\Models\ProductType;
use UnitEnum;

class ProductTypeResource extends Resource
{
    protected static ?string $model = ProductType::class;

    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?int $navigationSort = 15;

    protected static ?string $slug = 'product-types';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminGroup::Catalog;
    }

    public static function getModelLabel(): string
    {
        return __('catalog::admin.product_type.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('catalog::admin.product_type.plural');
    }

    public static function canAccess(): bool
    {
        return CatalogFeatures::enabled('product_types') && (auth()->user()?->can('catalog.manage') ?? false);
    }

    public static function form(Schema $schema): Schema
    {
        $t = fn (string $key) => __('catalog::admin.product_type.'.$key);

        return $schema->columns(2)->components([
            TextInput::make('name')->label($t('name'))->required()->maxLength(120),
            Select::make('unit')->label($t('unit'))->helperText($t('unit_help'))
                ->options(collect(ProductType::UNITS)->mapWithKeys(fn (string $unit) => [$unit => $t('units_long.'.$unit)])->all())
                ->default('pcs')->required()->native(false),
            Toggle::make('requires_shipping')->label($t('requires_shipping'))->helperText($t('requires_shipping_help'))->default(true),
            Toggle::make('is_unique')->label($t('is_unique'))->helperText($t('is_unique_help')),
            Select::make('customFields')->label($t('custom_fields'))->helperText($t('custom_fields_help'))
                ->relationship('customFields', 'key', fn ($query) => $query->where('entity', CustomField::PRODUCT))
                ->getOptionLabelFromRecordUsing(fn (CustomField $record) => $record->name)
                ->multiple()->preload()->columnSpanFull(),
            TextInput::make('position')->label($t('position'))->integer()->default(0),
            TranslationFields::section([
                'name' => fn (string $name) => TextInput::make($name)->label($t('name'))->maxLength(120),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $key) => __('catalog::admin.product_type.'.$key);

        return $table
            ->columns([
                AdminColumns::iconTile(fn (ProductType $record) => match (true) {
                    $record->unit !== 'pcs' => Heroicon::OutlinedScale,
                    $record->is_unique => Heroicon::OutlinedTag,
                    ! $record->requires_shipping => Heroicon::OutlinedDocumentText,
                    default => Heroicon::OutlinedTruck,
                }),
                TextColumn::make('name')->label($t('name'))->weight('semibold')->searchable()
                    // Pod názvom zhrnutie: cena za jednotku, doprava, jeden kus v košíku.
                    ->description(fn (ProductType $record) => collect([
                        $record->unit !== 'pcs' ? __('catalog::admin.product_type.price_per', ['unit' => $t('units.'.$record->unit)]) : null,
                        $record->requires_shipping ? $t('with_shipping') : $t('without_shipping'),
                        $record->is_unique ? $t('one_in_cart') : null,
                    ])->filter()->implode(' · ')),
                TextColumn::make('unit')->label($t('unit_short'))
                    ->formatStateUsing(fn (string $state) => $state === 'pcs' ? '—' : $t('units.'.$state))
                    ->tooltip(fn (string $state) => $t('units_long.'.$state)),
                AdminColumns::yesNo('requires_shipping', $t('shipping_short')),
                AdminColumns::yesNo('is_unique', $t('is_unique_short')),
                AdminColumns::usage('products_count', __('admin.list.products')),
            ])
            ->modifyQueryUsing(fn ($query) => $query->withCount('products'))
            ->searchPlaceholder($t('search'))
            ->defaultSort('position')
            ->reorderable('position')
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    DeleteAction::make(),
                ])->icon(Heroicon::EllipsisHorizontal)->color('gray'),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageProductTypes::route('/')];
    }

    /** V menu pod položkou „ProductResource“ (zobrazí sa po jej otvorení), aby bolo hlavné menu krátke. */
    public static function getNavigationParentItem(): ?string
    {
        return ProductResource::getNavigationLabel();
    }
}
