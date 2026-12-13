<?php

namespace Modules\Catalog\Filament\Resources\Products;

use App\Core\Content\ShopLocales;
use App\Core\Features\FeatureToggles;
use App\Core\Markets\Markets;
use App\Core\Support\Currencies;
use App\Core\Support\CurrencyContext;
use App\Core\Support\Price;
use App\Filament\AdminGroup;
use App\Filament\AdminViewport;
use App\Filament\Forms\MoneyInput;
use App\Filament\Forms\RichText;
use App\Filament\Forms\SideTabs;
use App\Filament\Tables\AdminColumns;
use App\Settings\CatalogSettings;
use App\Settings\TaxSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Grouping\Group as TableGroup;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Modules\Catalog\CatalogFeatures;
use Modules\Catalog\CustomFields\CustomField;
use Modules\Catalog\CustomFields\CustomFieldsForm;
use Modules\Catalog\Filament\ProductRelations;
use Modules\Catalog\Filament\ProductTabMenu;
use Modules\Catalog\Filament\Resources\Manufacturers\ManufacturerResource;
use Modules\Catalog\Filament\Resources\Products\Pages\CreateProduct;
use Modules\Catalog\Filament\Resources\Products\Pages\EditProduct;
use Modules\Catalog\Filament\Resources\Products\Pages\ListProducts;
use Modules\Catalog\Filament\Resources\Products\RelationManagers\OptionsRelationManager;
use Modules\Catalog\Filament\Resources\Products\RelationManagers\StockMovementsRelationManager;
use Modules\Catalog\Filament\Resources\Products\RelationManagers\VariantsRelationManager;
use Modules\Catalog\Models\Addon;
use Modules\Catalog\Models\AvailabilityStatus;
use Modules\Catalog\Models\Category;
use Modules\Catalog\Models\Product;
use Modules\Catalog\Models\ProductFile;
use Modules\Catalog\Models\ProductLabel;
use Modules\Catalog\Models\ProductType;
use Modules\Catalog\Models\ProductVariant;
use Modules\Catalog\Models\StockMovement;
use Modules\Catalog\ProductBulkEditor;
use Modules\Catalog\ProductDuplicator;
use Modules\Catalog\ProductWarnings;
use Modules\Catalog\StockLots;
use Modules\Catalog\StockService;
use Modules\Tax\Models\TaxRate;
use Throwable;
use UnitEnum;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    /** @var array<string, \Closure(): Component> Sekcie formulára z iných modulov. */
    private static array $extraSections = [];

    // Slovenčina a čeština nepíšu názvy veľkými začiatočnými písmenami každého slova.
    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminGroup::Catalog;
    }

    public static function getModelLabel(): string
    {
        return __('catalog::admin.product.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('catalog::admin.product.plural');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('catalog.manage') ?? false;
    }

    /**
     * Sekcia formulára produktu z iného modulu (napr. obaly pre evidenciu EPR).
     *
     * @param  \Closure(): Component  $section
     */
    /** Najväčšia dĺžka krátkeho popisu (počítadlo pod poľom). */
    public const SHORT_DESCRIPTION_LIMIT = 300;

    public static function addFormSection(string $key, \Closure $section): void
    {
        self::$extraSections[$key] = $section;
    }

    public static function form(Schema $schema): Schema
    {
        $t = fn (string $key) => __('catalog::admin.product.'.$key);
        $g = fn (string $key) => __('catalog::admin.product.groups.'.$key);

        // Bočné záložky v skupinách ako v návrhu. Pri úprave sú v záložkách aj zoznamy
        // (varianty, zľavy, pohyby skladu), nie pod formulárom.
        return $schema->columns(1)->components([
            View::make('filament.forms.side-tabs-menu')
                ->visible(fn (?Product $record) => $record !== null)
                ->viewData(fn (?Product $record, $livewire) => $record ? self::mobileMenu($record, $livewire) : []),
            SideTabs::make('productTabs', [
                'basic' => SideTabs::tab('basic', $t('tab_basic'), Heroicon::OutlinedPencil, group: $g('product'))->schema(self::basicTab()),
                'variants' => SideTabs::tab('variants', $t('tab_variants'), Heroicon::OutlinedSquare3Stack3d)
                    ->badge(fn (?Product $record) => $record?->variants()->count() ?: null)->badgeColor('gray')
                    ->schema(fn ($livewire) => self::variantsTab($livewire)),
                'prices' => SideTabs::tab('prices', $t('tab_prices'), Heroicon::OutlinedCurrencyEuro)
                    ->schema(fn ($livewire) => self::pricesTab($livewire)),
                'stock' => SideTabs::tab('stock', $t('tab_stock'), Heroicon::OutlinedCube)
                    ->schema(fn ($livewire) => self::stockTab($livewire)),
                'organize' => SideTabs::tab('organize', $t('tab_organize'), Heroicon::OutlinedTag, group: $g('organize'), short: $g('organize'))->schema(self::organizeTab()),
                'parameters' => SideTabs::tab('parameters', __('catalog::admin.custom_fields.plural'), Heroicon::OutlinedAdjustmentsHorizontal)
                    ->visible(fn () => CustomField::query()->forEntity(CustomField::PRODUCT)->exists())
                    ->schema(self::parametersTab()),
                'codes' => SideTabs::tab('codes', $t('tab_codes'), Heroicon::OutlinedQrCode, group: $g('data'))->schema(self::codesTab()),
                'safety' => SideTabs::tab('safety', $t('tab_safety'), Heroicon::OutlinedShieldCheck, short: $t('tab_safety_short'))->schema(self::safetyTab()),
                'seo' => SideTabs::tab('seo', $t('tab_seo'), Heroicon::OutlinedGlobeAlt, group: $g('web'), short: $t('tab_seo_short'))->schema(self::seoTab()),
                'translations' => SideTabs::translationsTab(described: false)
                    ->visible(fn (?Product $record, $livewire) => $record !== null && method_exists($livewire, 'translationTabState') && app(ShopLocales::class)->isMultilingual()),
                'more' => SideTabs::tab('more', $t('tab_more'), Heroicon::OutlinedEllipsisHorizontal, group: $g('more'), short: $g('more'))
                    ->schema(fn ($livewire) => self::moreTab($livewire)),
            ], compact: true),
            SideTabs::deleteLink(DeleteAction::make()->label($t('delete'))->successRedirectUrl(fn () => self::getUrl('index')))
                ->visible(fn (?Product $record) => $record !== null),
        ]);
    }

    /** Ručná zmena skladu s poznámkou do histórie (tlačidlo pri počte kusov; v hlavičke návrh nemá ponuku „…“). */
    private static function adjustStockAction(): Action
    {
        return Action::make('adjustStock')->label(__('catalog::admin.stock.adjust'))->tooltip(__('catalog::admin.stock.adjust'))
            ->icon(Heroicon::OutlinedArrowsUpDown)->color('gray')
            ->visible(fn (?Product $record) => $record !== null && ! app(StockLots::class)->enabled())
            ->schema([
                TextInput::make('quantity')->label(__('catalog::admin.stock.adjust_quantity'))
                    ->helperText(__('catalog::admin.stock.adjust_quantity_help'))->integer()->required()->notIn([0]),
                TextInput::make('note')->label(__('catalog::admin.stock.note'))->maxLength(255),
            ])
            ->action(function (array $data, Product $record, StockService $stock, $livewire): void {
                DB::transaction(function () use ($data, $stock, $record): void {
                    $locked = Product::query()->whereKey($record->id)->lockForUpdate()->firstOrFail();
                    $stock->adjust($locked, (int) $data['quantity'], StockMovement::MANUAL, null, $data['note'] ?? null);
                });

                Notification::make()->success()->title(__('catalog::admin.stock.adjusted'))->send();
                $livewire->redirect(self::getUrl('edit', ['record' => $record]));
            });
    }

    /**
     * Údaje mobilného prehľadu sekcií (F-M-Produkt): rovnaké skupiny a ikony ako bočné záložky, k tomu súhrny.
     *
     * @return array{groups: list<array{label: string, items: list<array<string, mixed>>}>, backUrl: string}
     */
    private static function mobileMenu(Product $record, mixed $livewire): array
    {
        $t = fn (string $key) => __('catalog::admin.product.'.$key);
        $g = fn (string $key) => __('catalog::admin.product.groups.'.$key);
        $summaries = ProductTabMenu::summaries($record, $livewire);
        $item = fn (string $key, string $label, Heroicon $icon) => ['key' => $key, 'label' => $label, 'icon' => $icon, 'url' => null]
            + ($summaries[$key] ?? ['summary' => null, 'warning' => false]);
        $multilingual = app(ShopLocales::class)->isMultilingual();
        $hasFields = CustomField::query()->forEntity(CustomField::PRODUCT)->exists();

        return [
            'backUrl' => self::getUrl('index'),
            'groups' => [
                ['label' => $g('product'), 'items' => [
                    $item('basic', $t('tab_basic'), Heroicon::OutlinedPencil),
                    $item('variants', $t('tab_variants'), Heroicon::OutlinedSquare3Stack3d),
                    $item('prices', $t('tab_prices'), Heroicon::OutlinedCurrencyEuro),
                    $item('stock', $t('tab_stock'), Heroicon::OutlinedCube),
                ]],
                ['label' => $g('organize'), 'items' => array_values(array_filter([
                    $item('organize', $t('tab_organize'), Heroicon::OutlinedTag),
                    $hasFields ? $item('parameters', __('catalog::admin.custom_fields.plural'), Heroicon::OutlinedAdjustmentsHorizontal) : null,
                ]))],
                ['label' => $g('data'), 'items' => [
                    $item('codes', $t('tab_codes'), Heroicon::OutlinedQrCode),
                    $item('safety', $t('tab_safety'), Heroicon::OutlinedShieldCheck),
                ]],
                ['label' => $g('web'), 'items' => array_values(array_filter([
                    $item('seo', $t('tab_seo'), Heroicon::OutlinedGlobeAlt),
                    $multilingual ? $item('translations', __('admin.translations.section'), Heroicon::OutlinedLanguage) : null,
                    $record->is_visible ? ['key' => null, 'label' => $t('view_in_shop'), 'icon' => Heroicon::OutlinedArrowTopRightOnSquare,
                        'url' => $record->url(), 'summary' => __('catalog::admin.product.menu.view_hint'), 'warning' => false] : null,
                ]))],
                ['label' => $g('more'), 'items' => [
                    $item('more', $t('tab_more'), Heroicon::OutlinedEllipsisHorizontal),
                ]],
            ],
        ];
    }

    /** Riadkový formulár záložky: nadpis s popisom, polia s popisom vľavo. */
    private static function rows(string $heading, string|\Closure|null $description = null): Section
    {
        return Section::make($heading)->description($description)->inlineLabel()->extraAttributes(['class' => 'admin-rows']);
    }

    /**
     * @return list<Component>
     */
    private static function basicTab(): array
    {
        $t = fn (string $key) => __('catalog::admin.product.'.$key);

        return [
            self::rows($t('tab_basic'), fn (?Product $record) => $record ? $t('help.basic') : $t('help.basic_new'))->schema([
                TextInput::make('name')->label($t('name'))->belowLabel($t('help.name'))->required()->maxLength(200),
                // Krátky popis je obyčajný text s počítadlom znakov (F-Produkt); staršie HTML sa pri načítaní odstráni.
                Textarea::make('short_description')->label($t('short_description'))->belowLabel($t('short_description_help'))
                    ->rows(2)->autosize()->maxLength(self::SHORT_DESCRIPTION_LIMIT)
                    ->formatStateUsing(fn (?string $state) => $state === null ? null : trim(html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '<br/>', '<br />'], ["</p>\n", "\n", "\n", "\n"], $state)))))
                    ->belowContent(fn (Textarea $component) => new HtmlString('<span class="admin-char-count" x-data x-text="(($wire.get(\''.$component->getStatePath().'\') ?? \'\').length) + \' / '.self::SHORT_DESCRIPTION_LIMIT.'\'"></span>')),
                FileUpload::make('images')->label($t('images'))
                    ->belowLabel($t('images_help'))
                    ->disk('public')->directory('products')->visibility('public')
                    ->image()->multiple()->reorderable()->appendFiles()->panelLayout('grid')
                    ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
                    ->maxFiles(20)->maxSize(8192)
                    // Zmenšenie už v prehliadači: rýchlejšie nahrávanie a menej miesta na hostingu.
                    ->imageResizeTargetWidth('2000')->imageResizeTargetHeight('2000')->imageResizeMode('contain')
                    ->imageResizeUpscale(false),
                RichText::description('description', 'products')->label($t('description'))->belowLabel($t('help.description')),
                Toggle::make('is_visible')->label($t('is_visible'))->belowLabel($t('is_visible_help'))->default(true),
                Select::make('hiddenMarkets')->label(__('admin.markets.hidden'))->belowLabel(__('admin.markets.hidden_help'))
                    ->relationship('hiddenMarkets', 'name', fn (Builder $query) => $query->where('is_default', false)->orderBy('position'))
                    ->multiple()->preload()
                    ->visible(fn () => app(Markets::class)->enabled()),
            ]),
        ];
    }

    /**
     * Varianty: pri novom produkte stačí zadať možnosti (napr. Veľkosť: S, M, L) – varianty sa vytvoria po uložení.
     * Pri úprave sú tu zoznamy možností a variantov.
     *
     * @return list<Component>
     */
    private static function variantsTab(mixed $livewire): array
    {
        $t = fn (string $key) => __('catalog::admin.variants.'.$key);

        if (! $livewire instanceof EditProduct) {
            return [
                Section::make($t('create_title'))->description($t('create_help'))->schema([
                    Repeater::make('variant_options')->hiddenLabel()
                        ->schema([
                            TextInput::make('name')->label($t('option_name'))->placeholder($t('option_name_placeholder'))->required()->maxLength(60),
                            TagsInput::make('values')->label($t('values'))->placeholder($t('values_placeholder'))->required()->splitKeys([',', 'Enter']),
                        ])
                        ->columns(['default' => 1, 'sm' => 2])
                        ->defaultItems(0)
                        ->maxItems(3)
                        ->addActionLabel($t('add_option')),
                ]),
            ];
        }

        return self::relationManagers($livewire, [OptionsRelationManager::class, VariantsRelationManager::class]);
    }

    /**
     * @return list<Component>
     */
    private static function pricesTab(mixed $livewire): array
    {
        $t = fn (string $key) => __('catalog::admin.product.'.$key);
        $currency = app(CurrencyContext::class)->current();

        return [
            self::rows($t('section_price'), $t('help.prices'))->schema([
                TextInput::make('price')->label($t('price'))
                    ->belowLabel(fn () => app(TaxSettings::class)->vat_payer && ! app(TaxSettings::class)->prices_include_vat ? $t('price_help_net') : $t('price_help'))
                    ->required()->rule(MoneyInput::RULE)->inputMode('decimal')->suffix(MoneyInput::symbol($currency))->extraAttributes(['class' => 'admin-money-field']),
                TextInput::make('compare_at_price')->label($t('compare_at_price'))->belowLabel($t('compare_at_price_help'))
                    ->rule(MoneyInput::RULE)->inputMode('decimal')->suffix(MoneyInput::symbol($currency))->extraAttributes(['class' => 'admin-money-field']),
                Select::make('tax_rate_id')->label($t('tax_rate'))
                    ->relationship('taxRate', 'id')
                    ->getOptionLabelFromRecordUsing(fn (TaxRate $record) => $record->label())
                    ->placeholder(fn () => ($default = TaxRate::default()) ? $t('tax_rate_default').': '.$default->label() : null)
                    ->visible(fn () => app(TaxSettings::class)->vat_payer),
                // Predajom vznikne darčeková poukážka (funkcia modulu objednávok).
                Toggle::make('is_gift_voucher')->label($t('is_gift_voucher'))->belowLabel($t('is_gift_voucher_help'))
                    ->visible(fn () => (bool) (($toggle = app(FeatureToggles::class)->find('orders.gift_vouchers')) && ($toggle->isEnabled)())),
                Text::make($t('tax_none'))->visible(fn () => ! app(TaxSettings::class)->vat_payer),
            ]),
            Section::make(__('catalog::admin.addon.plural'))
                ->description(__('catalog::admin.addon.product_help'))
                ->visible(fn () => CatalogFeatures::enabled('addons'))
                ->schema([
                    Select::make('addons')->hiddenLabel()
                        ->relationship('addons', 'id')
                        ->getOptionLabelFromRecordUsing(fn (Addon $record) => $record->name.' (+'.Price::format($record->price, $record->currency).')')
                        ->multiple()->preload(),
                ]),
            // Ceny v ďalších menách: nepovinné, inak sa prepočítajú kurzom.
            Section::make(__('admin.currencies.other_prices'))
                ->description(__('admin.currencies.other_prices_help'))
                ->visible(fn () => app(Currencies::class)->isMulticurrency())
                ->schema(fn () => collect(app(Currencies::class)->enabled())->skip(1)->map(fn (string $code) => Grid::make(['default' => 1, 'sm' => 2])->schema([
                    TextInput::make("other_prices.{$code}.price")->label(__('admin.currencies.price_in', ['currency' => $code]))
                        ->rule(MoneyInput::RULE)->inputMode('decimal')->suffix($code)
                        ->placeholder(fn (?Product $record) => ($converted = $record?->priceIn($code)) !== null ? Price::toDecimal($converted, $code) : null),
                    TextInput::make("other_prices.{$code}.compare_at")->label(__('admin.currencies.compare_at_in', ['currency' => $code]))
                        ->rule(MoneyInput::RULE)->inputMode('decimal')->suffix($code),
                ]))->values()->all()),
            ...self::relationManagers($livewire, [
                RelationManagers\QuantityDiscountsRelationManager::class,
                RelationManagers\GroupPricesRelationManager::class,
                RelationManagers\MarketPricesRelationManager::class,
            ]),
        ];
    }

    /**
     * @return list<Component>
     */
    private static function stockTab(mixed $livewire): array
    {
        $t = fn (string $key) => __('catalog::admin.product.'.$key);

        return [
            self::rows($t('section_stock'), $t('help.stock'))->schema([
                Toggle::make('track_stock')->label($t('track_stock'))->belowLabel($t('track_stock_help'))->default(true)->live(),
                TextInput::make('stock_quantity')->label($t('stock_quantity'))->integer()->default(0)->suffix(__('catalog::admin.pieces'))
                    // Pri skladoch a šaržiach sa sklad mení príjmom a inventúrou v časti „Zásoby“.
                    ->disabled(fn (?Product $record) => $record !== null && app(StockLots::class)->enabled())
                    ->helperText(fn (?Product $record) => $record !== null && app(StockLots::class)->enabled() ? __('catalog::admin.lots.managed_in_lots') : null)
                    ->suffixAction(self::adjustStockAction())
                    ->visible(fn (Get $get, ?Product $record) => (bool) $get('track_stock') && ! $record?->hasVariants()),
                Text::make(__('catalog::admin.variants.stock_on_variants'))
                    ->visible(fn (Get $get, ?Product $record) => (bool) $get('track_stock') && (bool) $record?->hasVariants()),
                TextInput::make('low_stock_threshold')->label($t('low_stock_threshold'))->belowLabel($t('low_stock_threshold_help'))
                    ->integer()->minValue(0)->suffix(__('catalog::admin.pieces'))->visible(fn (Get $get) => (bool) $get('track_stock')),
                Select::make('availability_status_id')->label(__('catalog::admin.product_extra.availability_status'))
                    ->belowLabel(__('catalog::admin.product_extra.availability_status_help'))
                    ->relationship('availabilityStatus', 'name')->getOptionLabelFromRecordUsing(fn ($record) => $record->name)
                    ->placeholder(__('catalog::admin.product_extra.availability_auto'))->preload(),
                Toggle::make('preorder_enabled')->label(__('catalog::admin.preorder.enabled'))->belowLabel(__('catalog::admin.preorder.enabled_help'))->live()
                    ->visible(fn (Get $get) => (bool) $get('track_stock') && CatalogFeatures::enabled('preorders')),
                DatePicker::make('preorder_available_at')->label(__('catalog::admin.preorder.available_at'))->belowLabel(__('catalog::admin.preorder.available_at_help'))
                    ->visible(fn (Get $get) => (bool) $get('track_stock') && (bool) $get('preorder_enabled') && CatalogFeatures::enabled('preorders')),
                TextInput::make('preorder_limit')->label(__('catalog::admin.preorder.limit'))->belowLabel(__('catalog::admin.preorder.limit_help'))
                    ->integer()->minValue(1)->suffix(__('catalog::admin.pieces'))
                    ->visible(fn (Get $get) => (bool) $get('track_stock') && (bool) $get('preorder_enabled') && CatalogFeatures::enabled('preorders')),
            ]),
            ...self::relationManagers($livewire, [
                RelationManagers\StockLotsRelationManager::class,
                StockMovementsRelationManager::class,
                RelationManagers\StockAlertsRelationManager::class,
            ]),
        ];
    }

    /**
     * @return list<Component>
     */
    private static function organizeTab(): array
    {
        $t = fn (string $key) => __('catalog::admin.product.'.$key);

        return [
            self::rows($t('tab_organize'), $t('help.organize'))->schema([
                Select::make('categories')->label($t('categories'))
                    ->relationship('categories', 'id')
                    ->getOptionLabelFromRecordUsing(fn (Category $record) => $record->pathName())
                    ->multiple()->preload()->searchable(),
                Select::make('labels')->label(__('catalog::admin.product_extra.labels'))->belowLabel(__('catalog::admin.product_extra.labels_help'))
                    ->relationship('labels', 'id')->getOptionLabelFromRecordUsing(fn ($record) => $record->name)->multiple()->preload(),
                Select::make('product_type_id')->label(__('catalog::admin.product_type.label'))
                    ->options(fn () => ProductType::query()->ordered()->get()->mapWithKeys(fn (ProductType $type) => [$type->id => $type->name])->all())
                    ->placeholder(__('catalog::admin.product_type.none'))
                    ->live()->native(false)
                    ->visible(fn () => CatalogFeatures::enabled('product_types')),
                TextInput::make('unit_amount')->label(__('catalog::admin.product_type.unit_amount'))
                    ->belowLabel(__('catalog::admin.product_type.unit_amount_help'))
                    ->numeric()->minValue(0.0001)
                    ->suffix(fn (Get $get) => ($type = $get('product_type_id') ? ProductType::find($get('product_type_id')) : null) ? __('catalog::admin.product_type.units.'.$type->unit) : null)
                    ->visible(fn (Get $get) => CatalogFeatures::enabled('product_types') && $get('product_type_id') && ProductType::find($get('product_type_id'))?->hasUnitPrice()),
            ]),
        ];
    }

    /**
     * @return list<Component>
     */
    private static function parametersTab(): array
    {
        return [
            Section::make(__('catalog::admin.custom_fields.plural'))
                // Pri zapnutých typoch produktov sa zobrazia iba polia typu (typ bez polí = všetky polia).
                ->schema(fn () => CustomFieldsForm::components(CustomField::PRODUCT, fn (CustomField $field) => function (Get $get) use ($field): bool {
                    $type = CatalogFeatures::enabled('product_types') && $get('product_type_id') ? ProductType::query()->with('customFields')->find($get('product_type_id')) : null;

                    return $type === null || $type->customFields->isEmpty() || $type->customFields->contains('id', $field->id);
                }))
                ->columns(['default' => 1, 'sm' => 2])
                ->visible(fn () => CustomField::query()->forEntity(CustomField::PRODUCT)->exists()),
        ];
    }

    /**
     * @return list<Component>
     */
    private static function codesTab(): array
    {
        $t = fn (string $key) => __('catalog::admin.product.'.$key);

        return [
            self::rows($t('tab_codes'), $t('help.codes'))->schema([
                TextInput::make('sku')->label($t('sku'))->maxLength(64)->unique(ignoreRecord: true),
                TextInput::make('ean')->label($t('ean'))->belowLabel($t('ean_help'))->rule('regex:/^\d{8,14}$/')->maxLength(14)->inputMode('numeric'),
                TextInput::make('weight')->label($t('weight'))->integer()->minValue(0)->suffix('g'),
                // Minimálne množstvo: všetky kusy produktu v košíku spolu (aj rôzne varianty).
                TextInput::make('min_quantity')->label(__('catalog::admin.min_quantity.label'))
                    ->belowLabel(__('catalog::admin.min_quantity.product_help'))
                    ->integer()->minValue(1)->maxValue(9999)->suffix(__('catalog::admin.min_quantity.suffix')),
            ]),
        ];
    }

    /**
     * @return list<Component>
     */
    private static function safetyTab(): array
    {
        $t = fn (string $key) => __('catalog::admin.product.'.$key);

        return [
            self::rows($t('section_safety'), $t('section_safety_help'))->schema([
                Select::make('manufacturer_id')->label($t('manufacturer'))
                    ->relationship('manufacturer', 'name', fn ($query) => $query->orderBy('position'))
                    ->searchable()->preload()
                    ->createOptionForm(ManufacturerResource::formFields()),
                Textarea::make('safety_info')->label($t('safety_info'))->belowLabel($t('safety_info_help'))->rows(3)->maxLength(5000),
            ]),
        ];
    }

    /**
     * @return list<Component>
     */
    private static function seoTab(): array
    {
        $t = fn (string $key) => __('catalog::admin.product.'.$key);

        return [
            self::rows(__('catalog::admin.seo'), $t('seo_help'))->schema([
                TextInput::make('slug')->label($t('slug'))->belowLabel(__('catalog::admin.slug_help'))->maxLength(220)
                    ->rule('regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'),
                TextInput::make('meta_title')->label(__('catalog::admin.meta_title'))->maxLength(70),
                Textarea::make('meta_description')->label(__('catalog::admin.meta_description'))->rows(2)->maxLength(170),
            ]),
        ];
    }

    /**
     * Ďalšie: digitálny produkt, balíček, sekcie iných modulov a ich zoznamy.
     *
     * @return list<Component>
     */
    private static function moreTab(mixed $livewire): array
    {
        return [
            Section::make(__('catalog::admin.digital.title'))
                ->description(__('catalog::admin.digital.help'))
                ->visible(fn () => CatalogFeatures::enabled('digital'))
                ->collapsed(fn (?Product $record) => ! $record?->is_digital)
                ->schema([
                    Toggle::make('is_digital')->label(__('catalog::admin.digital.is_digital'))->helperText(__('catalog::admin.digital.is_digital_help'))->live(),
                    Repeater::make('files')->hiddenLabel()
                        ->relationship('files')
                        ->visible(fn (Get $get) => (bool) $get('is_digital'))
                        ->orderColumn('position')
                        ->columns(['default' => 1, 'sm' => 2])
                        ->addActionLabel(__('catalog::admin.digital.add_file'))
                        ->schema([
                            FileUpload::make('path')->label(__('catalog::admin.digital.file'))
                                // Súkromný disk: súbor sa dá stiahnuť iba cez odkaz z objednávky.
                                ->disk(ProductFile::DISK)->directory(ProductFile::DIRECTORY)->visibility('private')
                                ->storeFileNamesIn('name')->maxSize(512000)->required()->downloadable(),
                            TextInput::make('name')->label(__('catalog::admin.digital.name'))->helperText(__('catalog::admin.digital.name_help'))->maxLength(255),
                        ]),
                ]),
            Section::make(__('catalog::admin.bundle.title'))
                ->description(__('catalog::admin.bundle.help'))
                ->visible(fn () => CatalogFeatures::enabled('bundles'))
                ->collapsed(fn (?Product $record) => ! $record?->is_bundle)
                ->schema([
                    Toggle::make('is_bundle')->label(__('catalog::admin.bundle.is_bundle'))->live(),
                    Repeater::make('bundleItems')->hiddenLabel()
                        ->relationship('bundleItems')
                        ->visible(fn (Get $get) => (bool) $get('is_bundle'))
                        ->orderColumn('position')
                        ->columns(['default' => 1, 'sm' => 3])
                        ->addActionLabel(__('catalog::admin.bundle.add_item'))
                        ->schema([
                            Select::make('product_id')->label(__('catalog::admin.bundle.product'))
                                // Balíček nemôže obsahovať seba ani iný balíček.
                                ->options(fn ($livewire) => Product::query()
                                    ->where('is_bundle', false)
                                    ->when(($livewire->record ?? null) instanceof Product, fn ($query) => $query->whereKeyNot($livewire->record->id))
                                    ->orderBy('id')->get()->mapWithKeys(fn (Product $product) => [$product->id => $product->name])->all())
                                ->searchable()->required()->live()
                                ->afterStateUpdated(fn (Set $set) => $set('product_variant_id', null)),
                            Select::make('product_variant_id')->label(__('catalog::admin.bundle.variant'))
                                ->options(fn (Get $get) => ProductVariant::query()
                                    ->where('product_id', $get('product_id'))->get()
                                    ->mapWithKeys(fn ($variant) => [$variant->id => $variant->name()])->all())
                                ->visible(fn (Get $get) => filled($get('product_id')) && ProductVariant::query()->where('product_id', $get('product_id'))->exists())
                                ->required(fn (Get $get) => filled($get('product_id')) && ProductVariant::query()->where('product_id', $get('product_id'))->exists()),
                            TextInput::make('quantity')->label(__('catalog::admin.bundle.quantity'))->numeric()->integer()->minValue(1)->default(1)->required(),
                        ]),
                ]),
            ...array_values(array_map(fn (\Closure $section) => $section(), self::$extraSections)),
            ...self::relationManagers($livewire, ProductRelations::all()),
        ];
    }

    /**
     * Zoznamy naviazané na produkt (relation managers) priamo v záložke formulára – iba pri úprave
     * a iba tie, ktoré sa pre produkt dajú zobraziť (zapnutá funkcia, oprávnenie).
     *
     * @param  array<class-string<RelationManager>>  $managers
     * @return list<Component>
     */
    private static function relationManagers(mixed $livewire, array $managers): array
    {
        if (! $livewire instanceof EditProduct) {
            return [];
        }

        $record = $livewire->getRecord();
        $components = [];

        foreach ($managers as $manager) {
            if (! $manager::canViewForRecord($record, EditProduct::class)) {
                continue;
            }

            $components[] = Livewire::make($manager, ['ownerRecord' => $record, 'pageClass' => EditProduct::class, ...$manager::getDefaultProperties()])
                ->key('product-relation-'.class_basename($manager));
        }

        return $components;
    }

    /** Riadok produktu na mobile: „12,50 € · Kategória“. */
    private static function mobileSummary(Product $record): string
    {
        $price = $record->priceIn();

        return collect([
            $price === null ? null : Price::format($price, app(CurrencyContext::class)->current()),
            $record->categories->first()?->name,
        ])->filter()->implode(' · ');
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $key) => __('catalog::admin.product.'.$key);

        return $table
            ->modifyQueryUsing(fn (Builder $query) => ProductWarnings::withCounts($query->with(['prices', 'categories'])))
            ->columns([
                // Hlavička „Produkt“ patrí nad náhľad aj názov (názov má prázdnu hlavičku), ako v návrhu.
                ImageColumn::make('images')->label(new HtmlString('<span>'.e($t('column_product')).'</span>'))->disk('public')
                    ->extraHeaderAttributes(['class' => 'admin-th-span'])->width('58px')->limit(1)->square()->imageSize(44)
                    // Produkt bez fotky: neutrálny zástupný obrázok, aby riadky v zozname neposkakovali.
                    ->defaultImageUrl(self::PLACEHOLDER_IMAGE),
                TextColumn::make('name')->label('')
                    ->extraCellAttributes(['class' => 'admin-name-cell', 'data-mobile' => 'primary'])
                    // Pod názvom: SKU alebo počet variantov; na mobile cena a kategória (ostatné stĺpce sú skryté).
                    ->description(fn (Product $record) => new HtmlString(
                        '<span class="admin-wide-only">'.e($record->variants_count > 0
                            ? trans_choice('catalog::admin.product.variants_count', $record->variants_count, ['count' => $record->variants_count])
                            : $record->sku)
                        // Na tablete nie je stĺpec Kategória – kategória je za kódom („FP-060 · Kuchyňa“).
                        .($record->categories->isNotEmpty() ? '<span class="admin-tablet-only">'.($record->variants_count > 0 || filled($record->sku) ? ' · ' : '').e($record->categories->first()->name).'</span>' : '')
                        .'</span>'
                        .'<span class="admin-compact-only">'.e(self::mobileSummary($record)).'</span>'
                    ))
                    ->weight('semibold')
                    // Skrytý produkt má pri názve štítok „Skrytý“.
                    ->formatStateUsing(fn (?string $state, Product $record) => new HtmlString(e($state).($record->is_visible ? '' : ' <span class="admin-chip">'.e($t('hidden_badge')).'</span>')))
                    ->searchable(query: fn (Builder $query, string $search) => $query->search($search))
                    ->sortable(query: fn (Builder $query, string $direction) => $query->orderBy('name->'.app(Product::class)->getLocale(), $direction))
                    ->wrap(),
                TextColumn::make('category_names')->label($t('column_category'))
                    ->state(fn (Product $record) => $record->categories->map(fn (Category $category) => $category->name)->all())
                    ->badge()->color('gray')->limitList(1)->toggleable()->visibleFrom('xl')->width('147px')
                    ->extraCellAttributes(['class' => 'admin-cat-cell']),
                TextColumn::make('price')->label($t('column_price'))
                    ->state(fn (Product $record) => $record->priceIn())
                    ->formatStateUsing(fn (?int $state) => $state === null ? '—' : Price::format($state, app(CurrencyContext::class)->current()))
                    ->weight('semibold')->alignEnd()
                    // Pri zľave je pod cenou prečiarknutá pôvodná cena.
                    ->description(fn (Product $record) => self::compareAtLabel($record))
                    ->color(fn (Product $record) => self::compareAtLabel($record) === null ? null : 'danger')
                    ->action(self::quickEditAction('quickEditPrice'))
                    ->width('116px')
                    ->extraCellAttributes(['data-mobile' => 'hidden']),
                TextColumn::make('stock_quantity')->label($t('stock'))
                    ->state(fn (Product $record) => self::stockState($record)['label'])
                    ->formatStateUsing(fn (string $state, Product $record) => '<span class="admin-dot admin-dot-'.e(self::stockState($record)['tone']).'">'.e($state).'</span>')
                    ->html()
                    ->action(self::quickEditAction('quickEditStock'))
                    ->width('168px')
                    ->extraCellAttributes(['data-mobile' => 'hidden'])
                    ->sortable(),
                AdminColumns::warnings(fn (Product $record) => array_map(
                    fn (array $warning) => $warning + ['url' => self::getUrl('edit', ['record' => $record])],
                    app(ProductWarnings::class)->for($record),
                ))->width('145px')->extraCellAttributes(['data-mobile' => 'icon']),
                TextColumn::make('is_visible')->label($t('status'))->toggleable(isToggledHiddenByDefault: true)
                    // Na mobile iba výnimka „Skrytý“; „V obchode“ je bežný stav a riadok by zbytočne zahlcoval.
                    ->extraCellAttributes(fn (Product $record) => $record->is_visible ? ['data-mobile' => 'hidden'] : [])
                    ->badge()
                    ->formatStateUsing(fn (bool $state) => $state ? $t('visible_badge') : $t('hidden_badge'))
                    ->color(fn (bool $state) => $state ? 'success' : 'gray'),
                TextColumn::make('updated_at')->label($t('updated_at'))->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            // Na mobile vedie riadok na detail (šípka), menu akcií je na väčšej obrazovke.
            ->extraAttributes(['data-mobile-linked' => true, 'data-mobile-group' => true])
            ->searchPlaceholder(fn () => AdminViewport::isPhone() ? $t('search_placeholder_mobile') : $t('search_placeholder_full'))
            // Zoskupenie podľa skladu (najprv vypredané, potom dochádzajúce, nakoniec ostatné) je predvolené
            // na telefóne; na väčšej obrazovke návrh tlačidlo zoskupenia v lište nemá.
            ->groups([self::stockGroup()])
            ->groupingSettingsHidden()
            // Na telefóne sú produkty podľa návrhu rozdelené na vypredané, dochádzajúce a ostatné.
            ->defaultGroup(AdminViewport::isPhone() ? 'stock' : null)
            ->filters([
                SelectFilter::make('categories')->label($t('categories'))
                    ->relationship('categories', 'id')
                    ->getOptionLabelFromRecordUsing(fn (Category $record) => $record->pathName())
                    ->multiple()->preload(),
                // Produkty so štítkom (odkaz „Zobraziť produkty“ zo zoznamu štítkov).
                SelectFilter::make('labels')->label(__('catalog::admin.product_labels.plural'))
                    ->relationship('labels', 'id')
                    ->getOptionLabelFromRecordUsing(fn (ProductLabel $record) => $record->name)
                    ->multiple()->preload(),
                SelectFilter::make('availabilityStatus')->label(__('catalog::admin.availability.plural'))
                    ->relationship('availabilityStatus', 'id')
                    ->getOptionLabelFromRecordUsing(fn (AvailabilityStatus $record) => $record->name)
                    ->multiple()->preload(),
                // Produkty výrobcu (odkaz „Zobraziť produkty“ zo zoznamu výrobcov).
                SelectFilter::make('manufacturer')->label(__('catalog::admin.manufacturer.plural'))
                    ->relationship('manufacturer', 'name')
                    ->multiple()->preload(),
                // Produkty s vyplneným parametrom (odkaz „Zobraziť produkty“ zo zoznamu parametrov).
                SelectFilter::make('customField')->label(__('catalog::admin.custom_fields.plural'))
                    ->options(fn () => CustomField::query()->forEntity(CustomField::PRODUCT)->get()->mapWithKeys(fn (CustomField $field) => [$field->getKey() => $field->name])->all())
                    ->query(fn ($query, array $data) => filled($data['value'] ?? null)
                        ? $query->whereHas('customFieldValues', fn ($values) => $values->where('custom_field_id', $data['value']))
                        : $query),
                // Produkty typu (odkaz „Zobraziť produkty“ zo zoznamu typov produktov).
                SelectFilter::make('product_type_id')->label(__('catalog::admin.product_type.plural'))
                    ->relationship('productType', 'name')
                    ->getOptionLabelFromRecordUsing(fn (ProductType $record) => $record->name)
                    ->visible(fn () => CatalogFeatures::enabled('product_types'))
                    ->preload(),
                // Produkty s doplnkom (odkaz „Zobraziť produkty“ zo zoznamu doplnkov).
                SelectFilter::make('addons')->label(__('catalog::admin.addon.plural'))
                    ->relationship('addons', 'id')
                    ->getOptionLabelFromRecordUsing(fn (Addon $record) => $record->name)
                    ->visible(fn () => CatalogFeatures::enabled('addons'))
                    ->multiple()->preload(),
                TernaryFilter::make('is_visible')->label($t('is_visible')),
                Filter::make('sold_out')->label($t('sold_out'))
                    ->query(fn (Builder $query) => $query->where('track_stock', true)->where('stock_quantity', '<=', 0)),
            ])
            ->recordActions([
                // Akcie v menu „…“ podľa návrhu: upraviť, duplikovať, otvoriť v obchode, skryť/zobraziť, odstrániť.
                ActionGroup::make([
                    ActionGroup::make([
                        EditAction::make()->icon(Heroicon::OutlinedPencil)->color('gray'),
                        Action::make('duplicate')->label($t('duplicate'))->icon(Heroicon::OutlinedDocumentDuplicate)
                            ->action(function (Product $record, ProductDuplicator $duplicator, $livewire) use ($t): void {
                                $copy = $duplicator->duplicate($record);
                                Notification::make()->success()->title($t('duplicated'))->send();
                                $livewire->redirect(self::getUrl('edit', ['record' => $copy]), navigate: true);
                            }),
                        Action::make('viewInShop')->label($t('open_in_shop'))->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                            ->url(fn (Product $record) => $record->url(), shouldOpenInNewTab: true)
                            ->visible(fn (Product $record) => $record->is_visible),
                        Action::make('toggleVisibility')
                            ->label(fn (Product $record) => $record->is_visible ? $t('bulk_hide') : $t('bulk_show'))
                            ->icon(fn (Product $record) => $record->is_visible ? Heroicon::OutlinedEyeSlash : Heroicon::OutlinedEye)
                            ->action(fn (Product $record) => $record->update(['is_visible' => ! $record->is_visible])),
                    ])->dropdown(false),
                    DeleteAction::make(),
                ])->icon(Heroicon::EllipsisHorizontal)->color('gray'),
            ])
            ->recordUrl(fn (Product $record) => self::getUrl('edit', ['record' => $record]))
            // Hromadné akcie ako tlačidlá v lište výberu („1 vybraný · Zmeniť cenu · Kategória · Skryť · Odstrániť“).
            ->toolbarActions([
                BulkAction::make('changePrice')->label($t('bulk_price_short'))->modalHeading($t('bulk_price'))->icon(Heroicon::OutlinedReceiptPercent)
                    ->modalWidth('lg')
                    ->modalDescription($t('bulk_price_help'))
                    ->schema([
                        TextInput::make('percent')->label($t('bulk_price_percent'))
                            ->helperText($t('bulk_price_percent_help'))
                            ->numeric()->required()->minValue(-90)->maxValue(500)->notIn(['0'])->suffix('%')->live(onBlur: true),
                        Toggle::make('keep_compare_at')->label($t('bulk_price_keep'))->helperText($t('bulk_price_keep_help'))
                            ->visible(fn (Get $get) => (float) $get('percent') < 0),
                    ])
                    ->action(function (Collection $records, array $data, ProductBulkEditor $editor) use ($t): void {
                        $editor->changePrices($records, (float) $data['percent'], (bool) ($data['keep_compare_at'] ?? false));
                        Notification::make()->success()->title($t('bulk_done'))->send();
                    })
                    ->deselectRecordsAfterCompletion(),
                BulkAction::make('categories')->label($t('bulk_categories_short'))->modalHeading($t('bulk_categories'))->icon(Heroicon::OutlinedFolder)
                    ->modalWidth('lg')
                    ->schema([
                        Select::make('categories')->label($t('categories'))
                            ->options(fn () => Category::query()->get()->mapWithKeys(fn (Category $category) => [$category->id => $category->pathName()])->sort()->all())
                            ->multiple()->searchable()->required(),
                        Toggle::make('replace')->label($t('bulk_categories_replace'))->helperText($t('bulk_categories_replace_help')),
                    ])
                    ->action(function (Collection $records, array $data, ProductBulkEditor $editor) use ($t): void {
                        $editor->assignCategories($records, array_map('intval', $data['categories']), (bool) ($data['replace'] ?? false));
                        Notification::make()->success()->title($t('bulk_done'))->send();
                    })
                    ->deselectRecordsAfterCompletion(),
                BulkAction::make('show')->label($t('bulk_show_short'))->icon(Heroicon::OutlinedEye)
                    ->action(fn (Collection $records) => $records->each->update(['is_visible' => true]))
                    ->deselectRecordsAfterCompletion(),
                BulkAction::make('hide')->label($t('bulk_hide_short'))->icon(Heroicon::OutlinedEyeSlash)
                    ->action(fn (Collection $records) => $records->each->update(['is_visible' => false]))
                    ->deselectRecordsAfterCompletion(),
                DeleteBulkAction::make()->label($t('bulk_delete_short')),
            ]);
    }

    /**
     * Skupina zoznamu podľa stavu skladu (0 vypredané, 1 dochádza, 2 na sklade alebo neobmedzený sklad).
     * Poradie a výber záznamov skupiny počíta databáza rovnako ako stockState() pri zobrazení.
     */
    private static function stockGroup(): TableGroup
    {
        $keys = ['bad' => '0', 'warn' => '1'];
        $titles = ['0' => 'tabs.sold_out', '1' => 'group_low', '2' => 'tabs.in_stock'];

        return TableGroup::make('stock')
            ->label(__('catalog::admin.product.stock'))->titlePrefixedWithLabel(false)
            ->getKeyFromRecordUsing(fn (Product $record) => $keys[self::stockState($record)['tone']] ?? '2')
            ->getTitleFromRecordUsing(fn (Product $record) => __('catalog::admin.product.'.$titles[$keys[self::stockState($record)['tone']] ?? '2']))
            // Počet produktov skupiny podľa aktuálneho filtra, záložky a hľadania („VYPREDANÉ 2“ v návrhu).
            ->getDescriptionFromRecordUsing(function (Product $record, HasTable $livewire) use ($keys): string {
                $key = (int) ($keys[self::stockState($record)['tone']] ?? '2');
                $query = $livewire->getFilteredTableQuery()->clone()->reorder();

                return (string) $query->whereRaw(self::stockGroupSql($query).' = ?', [self::defaultLowStockThreshold(), $key])->count();
            })
            ->orderQueryUsing(fn (Builder $query, string $direction) => $query->orderByRaw(self::stockGroupSql($query).' '.($direction === 'desc' ? 'desc' : 'asc'), [self::defaultLowStockThreshold()]))
            ->scopeQueryByKeyUsing(fn (Builder $query, ?string $key) => $query->whereRaw(self::stockGroupSql($query).' = ?', [self::defaultLowStockThreshold(), (int) $key]));
    }

    /** SQL výraz skupiny skladu; pri produktoch s variantmi sa sčíta sklad variantov. */
    private static function stockGroupSql(Builder $query): string
    {
        $grammar = $query->getQuery()->getGrammar();
        $products = $grammar->wrapTable('products');
        $variants = $grammar->wrapTable('product_variants');
        $quantity = "(CASE WHEN EXISTS (SELECT 1 FROM {$variants} WHERE {$variants}.product_id = {$products}.id)"
            ." THEN (SELECT COALESCE(SUM({$variants}.stock_quantity), 0) FROM {$variants} WHERE {$variants}.product_id = {$products}.id)"
            ." ELSE {$products}.stock_quantity END)";

        return "(CASE WHEN {$products}.track_stock = 0 THEN 2 WHEN {$quantity} <= 0 THEN 0"
            ." WHEN {$quantity} <= COALESCE({$products}.low_stock_threshold, ?) THEN 1 ELSE 2 END)";
    }

    private static function defaultLowStockThreshold(): int
    {
        try {
            return app(CatalogSettings::class)->low_stock_threshold;
        } catch (Throwable) {
            return 3;
        }
    }

    /** Prečiarknutá pôvodná cena pri zľave, inak null. */
    private static function compareAtLabel(Product $record): ?HtmlString
    {
        $currency = app(CurrencyContext::class)->current();
        $compareAt = $record->compareAtPriceIn($currency);
        $price = $record->priceIn($currency);

        if ($compareAt === null || $price === null || $compareAt <= $price) {
            return null;
        }

        return new HtmlString('<s class="admin-strike">'.e(Price::format($compareAt, $currency)).'</s>');
    }

    /** Zástupný obrázok produktu bez fotky (sivý rámik s ikonou fotky). */
    public const PLACEHOLDER_IMAGE = 'data:image/svg+xml,%3Csvg%20xmlns=%27http://www.w3.org/2000/svg%27%20viewBox=%270%200%2044%2044%27%3E%3Cdefs%3E%3ClinearGradient%20id=%27g%27%20x1=%270%27%20y1=%270%27%20x2=%271%27%20y2=%271%27%3E%3Cstop%20offset=%270%27%20stop-color=%27%23e0e7ff%27/%3E%3Cstop%20offset=%271%27%20stop-color=%27%23eef2ff%27/%3E%3C/linearGradient%3E%3C/defs%3E%3Crect%20width=%2744%27%20height=%2744%27%20rx=%2710%27%20fill=%27url%28%23g%29%27/%3E%3Cg%20transform=%27translate%2813%2013%29%20scale%28.75%29%27%20fill=%27none%27%20stroke=%27%236366f1%27%20stroke-width=%271.8%27%20stroke-linecap=%27round%27%20stroke-linejoin=%27round%27%3E%3Crect%20x=%273%27%20y=%274%27%20width=%2718%27%20height=%2716%27%20rx=%272%27/%3E%3Ccircle%20cx=%279%27%20cy=%2710%27%20r=%272%27/%3E%3Cpath%20d=%27m21%2017-5-5-9%208%27/%3E%3C/g%3E%3C/svg%3E';

    /**
     * Rýchla úprava ceny a skladu priamo zo zoznamu (kliknutím na cenu alebo sklad).
     */
    private static function quickEditAction(string $name = 'quickEdit'): Action
    {
        $t = fn (string $key) => __('catalog::admin.product.'.$key);

        return Action::make($name)->label($t('quick_edit'))->icon(Heroicon::OutlinedBolt)
            ->modalHeading(fn (Product $record) => $record->name)
            ->modalWidth('md')
            ->modalSubmitActionLabel(__('filament-actions::edit.single.modal.actions.save.label'))
            ->fillForm(function (Product $record): array {
                $currency = app(CurrencyContext::class)->current();
                $price = $record->enteredPriceIn($currency);
                $compareAt = $record->enteredCompareAtPriceIn($currency);

                return [
                    'price' => $price === null ? null : Price::toDecimal($price, $currency),
                    'compare_at_price' => $compareAt === null ? null : Price::toDecimal($compareAt, $currency),
                    'stock_quantity' => $record->stock_quantity,
                ];
            })
            ->schema(fn (Product $record) => [
                TextInput::make('price')->label($t('price'))->required()->rule(MoneyInput::RULE)->inputMode('decimal')
                    ->suffix(app(CurrencyContext::class)->current())->autofocus(),
                TextInput::make('compare_at_price')->label($t('compare_at_price'))->helperText($t('compare_at_price_help'))
                    ->rule(MoneyInput::RULE)->inputMode('decimal')->suffix(app(CurrencyContext::class)->current()),
                app(ProductBulkEditor::class)->canEditStock($record)
                    ? TextInput::make('stock_quantity')->label($t('stock_quantity'))->integer()->required()->suffix(__('catalog::admin.pieces'))
                    : Text::make($record->hasVariants() ? __('catalog::admin.variants.stock_on_variants') : ($record->track_stock ? __('catalog::admin.lots.managed_in_lots') : $t('stock_unlimited'))),
            ])
            ->action(function (Product $record, array $data, ProductBulkEditor $editor): void {
                $currency = app(CurrencyContext::class)->current();
                $editor->quickUpdate(
                    $record,
                    $currency,
                    Price::toMinor((string) $data['price'], $currency),
                    filled($data['compare_at_price'] ?? null) ? Price::toMinor((string) $data['compare_at_price'], $currency) : null,
                    isset($data['stock_quantity']) ? (int) $data['stock_quantity'] : null,
                );
                Notification::make()->success()->title(__('filament-actions::edit.single.notifications.saved.title'))->send();
            });
    }

    /**
     * Stav skladu pre zoznam: text a tón farebnej bodky (neobmedzene, vypredané, dochádza, skladom).
     *
     * @return array{label: string, tone: string}
     */
    public static function stockState(Product $record): array
    {
        $t = fn (string $key, array $replace = []) => __('catalog::admin.product.'.$key, $replace);

        if (! $record->track_stock) {
            return ['label' => $t('stock_unlimited'), 'tone' => 'muted'];
        }

        $quantity = $record->variants_count > 0 ? (int) $record->variants_sum_stock_quantity : (int) $record->stock_quantity;

        return match (true) {
            $quantity <= 0 => ['label' => $t('sold_out'), 'tone' => 'bad'],
            $quantity <= app(StockService::class)->lowStockThreshold($record) => ['label' => $t('stock_last', ['count' => $quantity]), 'tone' => 'warn'],
            default => ['label' => $t('stock_pcs', ['count' => $quantity]), 'tone' => 'ok'],
        };
    }

    public static function getRelations(): array
    {
        return [
            OptionsRelationManager::class,
            VariantsRelationManager::class,
            RelationManagers\MarketPricesRelationManager::class,
            RelationManagers\GroupPricesRelationManager::class,
            RelationManagers\QuantityDiscountsRelationManager::class,
            RelationManagers\StockLotsRelationManager::class,
            StockMovementsRelationManager::class,
            RelationManagers\StockAlertsRelationManager::class,
            ...ProductRelations::all(),
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['search_text'];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProducts::route('/'),
            'create' => CreateProduct::route('/create'),
            'edit' => EditProduct::route('/{record}/edit'),
        ];
    }
}
