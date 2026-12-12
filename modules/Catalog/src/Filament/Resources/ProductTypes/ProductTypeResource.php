<?php

namespace Modules\Catalog\Filament\Resources\ProductTypes;

use App\Filament\AdminGroup;
use App\Filament\Concerns\FillsContentTranslations;
use App\Filament\Forms\TranslationFields;
use App\Filament\Tables\AdminColumns;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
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

    /** Ikona dlaždice podľa vlastností typu (F-TypyProduktov): váha, jedinečný kus, bez dopravy, doprava. */
    public static function tileSvg(ProductType $record, int $size = 18): string
    {
        $paths = match (true) {
            $record->unit !== 'pcs' => '<path d="M12 4v16M5 20h14M6 8h12M6 8l-3 6a3 3 0 0 0 6 0zM18 8l-3 6a3 3 0 0 0 6 0z"/>',
            (bool) $record->is_unique => '<path d="M3 12V3h9l9 9-9 9z"/><circle cx="7.5" cy="7.5" r="1.5"/>',
            ! $record->requires_shipping => '<path d="M6 2h9l5 5v15H6z"/><path d="M14 2v6h6M9 13h8M9 17h8"/>',
            default => '<path d="M2 6h12v10H2zM14 10h4l4 4v2h-8"/><circle cx="6" cy="18" r="2"/><circle cx="18" cy="18" r="2"/>',
        };

        return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$paths.'</svg>';
    }

    /** Zhrnutie pod názvom: cena za jednotku, doprava, jeden kus v košíku. */
    public static function summary(ProductType $record): string
    {
        $t = fn (string $key, array $replace = []) => __('catalog::admin.product_type.'.$key, $replace);

        return collect([
            $record->unit !== 'pcs' ? $t('price_per', ['unit' => $t('units.'.$record->unit)]) : null,
            $record->requires_shipping ? $t('with_shipping') : $t('without_shipping'),
            $record->is_unique ? $t('one_in_cart') : null,
        ])->filter()->implode(' · ');
    }

    /**
     * Upozornenia typu: nepoužíva ho žiadny produkt.
     *
     * @return list<array{text: string, fix?: string, url?: string}>
     */
    public static function warnings(ProductType $record): array
    {
        $count = $record->products_count ?? $record->products()->count();

        return (int) $count === 0 ? [[
            'text' => __('catalog::admin.product_type.unused_warning'),
            'fix' => __('catalog::admin.product_type.assign'),
            'url' => ProductResource::getUrl('index'),
        ]] : [];
    }

    public static function form(Schema $schema): Schema
    {
        $t = fn (string $key, array $replace = []) => __('catalog::admin.product_type.'.$key, $replace);

        return $schema->components([
            // Náhľad ceny v obchode podľa jednotky a dopravy (F-TypyProduktov, úprava).
            View::make('catalog::filament.previews.product-type-price')
                ->viewData(fn (Get $get) => ['unit' => $get('unit') ?? 'pcs', 'shipping' => (bool) $get('requires_shipping')])
                ->visibleOn('edit'),
            View::make('filament.panel-warnings')
                ->viewData(fn (?ProductType $record) => ['warnings' => $record === null ? [] : self::warnings($record)])
                ->visible(fn (string $operation, ?ProductType $record) => $operation === 'edit' && $record !== null && self::warnings($record) !== []),
            TextInput::make('name')->label($t('name'))->placeholder($t('name_placeholder'))->required()->maxLength(120),
            ToggleButtons::make('unit')->label($t('unit'))
                ->options(collect(ProductType::UNITS)->mapWithKeys(fn (string $unit) => [$unit => $t('units_segment.'.$unit)])->all())
                ->helperText(fn (Get $get) => ($get('unit') ?? 'pcs') === 'pcs' ? $t('unit_help') : $t('unit_help_selected', ['unit' => $t('units.'.$get('unit'))]))
                ->default('pcs')->required()->markAsRequired(false)
                ->inline()->grouped()->live()
                ->extraAttributes(['class' => 'admin-seg-4']),
            Toggle::make('requires_shipping')->label($t('requires_shipping'))->helperText($t('requires_shipping_help'))->default(true)->live(),
            Toggle::make('is_unique')->label($t('is_unique'))->helperText($t('is_unique_help')),
            // Vlastné polia typu (mimo návrhu): zbalený riadok v štýle „Preklady“.
            Section::make($t('custom_fields'))
                ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
                ->description(fn (?ProductType $record) => $record?->customFields->pluck('name')->filter()->implode(', ') ?: $t('custom_fields_all'))
                ->extraAttributes(['class' => 'admin-tr-rows admin-acc'])
                ->contained(false)->collapsible()->collapsed()
                ->visible(fn () => CustomField::query()->where('entity', CustomField::PRODUCT)->exists())
                ->schema([
                    Select::make('customFields')->hiddenLabel()->helperText($t('custom_fields_help'))
                        ->relationship('customFields', 'key', fn ($query) => $query->where('entity', CustomField::PRODUCT))
                        ->getOptionLabelFromRecordUsing(fn (CustomField $record) => $record->name)
                        ->multiple()->preload(),
                ]),
            TranslationFields::rows('name', fn (string $name) => TextInput::make($name)->maxLength(120), collapsed: true),
        ]);
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $key) => __('catalog::admin.product_type.'.$key);
        $tone = ['bg' => '#eef2ff', 'fg' => '#4f46e5'];
        $products = fn (ProductType $record) => (int) $record->products_count === 0
            ? __('admin.list.no_products')
            : trans_choice('admin.list.products_count', (int) $record->products_count, ['count' => (int) $record->products_count]);

        return $table
            ->columns([
                AdminColumns::dragHandle(),
                // Dlaždica s ikonou, názov s ikonou upozornenia a zhrnutie pod ním.
                TextColumn::make('name')->label($t('column_name'))->searchable()
                    ->formatStateUsing(function (ProductType $record) use ($tone) {
                        $warnings = self::warnings($record);
                        $warning = $warnings === [] ? '' : '<span class="admin-inline-warn" title="'.e(collect($warnings)->pluck('text')->implode(' · ')).'">'
                            .'<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 2 20h20z"/><path d="M12 10v4M12 17h.01"/></svg></span>';

                        return new HtmlString('<span class="admin-initials-name"><span class="admin-initials-tile" style="background:'.$tone['bg'].';color:'.$tone['fg'].'">'
                            .self::tileSvg($record).'</span><span class="admin-initials-text">'
                            .'<span class="admin-initials-title">'.e($record->name).$warning.'</span>'
                            .'<span class="admin-initials-meta">'.e(self::summary($record)).'</span></span></span>');
                    })
                    ->extraCellAttributes(['data-mobile' => 'hidden']),
                TextColumn::make('unit')->label($t('unit_short'))
                    ->formatStateUsing(fn (string $state) => $state === 'pcs' ? '—' : $t('units.'.$state))
                    ->color(fn (string $state) => $state === 'pcs' ? 'gray' : null)
                    ->tooltip(fn (string $state) => $t('units_long.'.$state))
                    ->extraCellAttributes(['class' => 'admin-pt-cell', 'data-mobile' => 'hidden'])
                    ->width('6.5rem')->visibleFrom('xl'),
                AdminColumns::yesNo('requires_shipping', $t('shipping_short'))
                    ->extraCellAttributes(['class' => 'admin-pt-cell admin-pt-yn', 'data-mobile' => 'hidden'])->width('6.5rem'),
                AdminColumns::yesNo('is_unique', $t('is_unique_short'))
                    ->extraCellAttributes(['class' => 'admin-pt-cell admin-pt-yn', 'data-mobile' => 'hidden'])->width('6.5rem')->visibleFrom('xl'),
                AdminColumns::usage('products_count', __('admin.list.products'))
                    ->extraCellAttributes(['class' => 'admin-pt-cell', 'data-mobile' => 'hidden'])->width('7.875rem'),
                AdminColumns::mobileRow(
                    tile: fn (ProductType $record) => [...$tone, 'icon' => self::tileSvg($record)],
                    title: fn (ProductType $record) => $record->name,
                    meta: fn (ProductType $record) => self::summary($record).' · '.$products($record),
                    warnings: fn (ProductType $record) => self::warnings($record),
                ),
            ])
            ->modifyQueryUsing(fn ($query) => $query->withCount('products'))
            ->searchPlaceholder($t('search'))
            ->defaultSort('position')
            ->reorderable('position')
            ->recordActions([
                ActionGroup::make([
                    ActionGroup::make([
                        EditAction::make()->icon(Heroicon::OutlinedPencilSquare)->color('gray')
                            ->mutateRecordDataUsing(fn (array $data, ProductType $record) => FillsContentTranslations::contentTranslationsForForm($record, $data)),
                        Action::make('showProducts')->label($t('show_products'))->icon(Heroicon::OutlinedCube)->color('gray')
                            ->url(fn (ProductType $record) => ProductResource::getUrl('index', ['filters' => ['product_type_id' => ['value' => $record->getKey()]]])),
                    ])->dropdown(false),
                    DeleteAction::make(),
                ])->icon(Heroicon::EllipsisHorizontal)->color('gray'),
            ])
            ->paginated(false);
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
