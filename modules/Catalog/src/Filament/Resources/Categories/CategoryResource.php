<?php

namespace Modules\Catalog\Filament\Resources\Categories;

use App\Filament\AdminGroup;
use App\Filament\Forms\BlockBuilder;
use App\Filament\Forms\DisplayOptions;
use App\Filament\Forms\RichText;
use App\Filament\Forms\SideTabs;
use App\Filament\Tables\AdminColumns;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Modules\Catalog\CustomFields\CustomField;
use Modules\Catalog\CustomFields\CustomFieldsSection;
use Modules\Catalog\Filament\Resources\Categories\Pages\CreateCategory;
use Modules\Catalog\Filament\Resources\Categories\Pages\EditCategory;
use Modules\Catalog\Filament\Resources\Categories\Pages\ListCategories;
use Modules\Catalog\Models\Category;
use UnitEnum;

class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;

    // Slovenčina a čeština nepíšu názvy veľkými začiatočnými písmenami každého slova.
    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFolder;

    protected static ?int $navigationSort = 11;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminGroup::Catalog;
    }

    public static function getModelLabel(): string
    {
        return __('catalog::admin.category.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('catalog::admin.category.plural');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('catalog.manage') ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        $t = fn (string $key) => __('catalog::admin.category.'.$key);
        $h = fn (string $key) => __('catalog::admin.category.help.'.$key);

        // Bočné záložky ako v návrhu; každá záložka je riadkový formulár (popis vľavo, pole vpravo).
        return $schema->columns(1)->components([
            SideTabs::make('categoryTabs', [
                'basic' => SideTabs::tab('basic', $t('tab_basic'), Heroicon::OutlinedPencil, $h('tab_basic'))->schema([
                    Section::make($t('tab_basic'))->description($h('section_basic'))->inlineLabel()->extraAttributes(['class' => 'admin-rows'])->schema([
                        TextInput::make('name')->label($t('name'))->belowLabel($h('name'))->required()->maxLength(160),
                        Select::make('parent_id')
                            ->label($t('parent'))->belowLabel($h('parent'))
                            ->placeholder($t('no_parent'))
                            ->options(fn (?Category $record) => Category::query()
                                ->when($record, fn ($query) => $query->whereNotIn('id', $record->descendantIdsWithSelf()))
                                ->with('parent.parent')
                                ->get()
                                ->mapWithKeys(fn (Category $category) => [$category->id => $category->pathName()])
                                ->sort())
                            ->searchable(),
                        FileUpload::make('image')->label($t('image'))->belowLabel($h('image'))
                            ->disk('public')->directory('categories')->visibility('public')
                            ->image()->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
                            ->maxSize(4096)->imageResizeTargetWidth('1600')->imageResizeMode('contain'),
                        RichText::make('description', 'categories')->label($t('description'))->belowLabel($h('description')),
                        Toggle::make('is_visible')->label($t('is_visible'))->belowLabel($h('is_visible'))->default(true),
                        // Spoločné minimum pre všetky produkty kategórie a jej podkategórií (druhy sa dajú kombinovať).
                        TextInput::make('min_quantity')->label(__('catalog::admin.min_quantity.label'))
                            ->belowLabel(__('catalog::admin.min_quantity.category_help'))
                            ->placeholder($h('no_limit'))
                            ->integer()->minValue(1)->maxValue(9999)->suffix(__('catalog::admin.min_quantity.suffix')),
                        TextInput::make('position')->label($t('position'))->belowLabel($h('position'))->numeric()->default(0)->minValue(0),
                    ]),
                    CustomFieldsSection::make(CustomField::CATEGORY),
                ]),
                'appearance' => SideTabs::tab('appearance', $t('tab_appearance'), Heroicon::OutlinedSwatch, $h('tab_appearance'))->schema([
                    DisplayOptions::section(category: true)->collapsed(false),
                    BlockBuilder::section(__('admin.blocks.category_help'))->collapsed(false),
                ]),
                'seo' => SideTabs::tab('seo', $t('tab_seo'), Heroicon::OutlinedGlobeAlt, $h('tab_seo'))->schema([
                    Section::make($t('tab_seo'))->description($h('tab_seo'))->inlineLabel()->extraAttributes(['class' => 'admin-rows'])->schema([
                        TextInput::make('slug')->label($t('slug'))->belowLabel(__('catalog::admin.slug_help'))->maxLength(180)
                            ->rule('regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'),
                        TextInput::make('meta_title')->label(__('catalog::admin.meta_title'))->belowLabel($h('meta_title'))->maxLength(70),
                        Textarea::make('meta_description')->label(__('catalog::admin.meta_description'))->belowLabel($h('meta_description'))->rows(3)->maxLength(170),
                    ]),
                ]),
                'products' => SideTabs::tab('products', $t('products'), Heroicon::OutlinedCube, $h('tab_products'))
                    ->badge(fn (?Category $record) => $record?->products()->count() ?: null)->badgeColor('gray')
                    ->visible(fn (?Category $record) => $record !== null)
                    ->schema([
                        Section::make($t('products'))->description($h('tab_products'))->schema([
                            View::make('catalog::filament.category-products')
                                ->viewData(fn (?Category $record) => ['products' => $record?->products()->orderBy('products.id')->limit(100)->get() ?? collect()]),
                        ]),
                    ]),
            ]),
        ]);
    }

    /** Zástupný obrázok kategórie bez fotky. */
    private const PLACEHOLDER_IMAGE = 'data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 44 44%27%3E%3Crect width=%2744%27 height=%2744%27 rx=%2710%27 fill=%27%23eef0ff%27/%3E%3Cpath d=%27M15 27l4-5 3 3.5 2.5-3L29 27z%27 fill=%27%23a5a8f0%27/%3E%3Ccircle cx=%2718%27 cy=%2718%27 r=%272%27 fill=%27%23a5a8f0%27/%3E%3C/svg%3E';

    /** Hĺbka kategórie v strome (0 = hlavná). */
    public static function depth(Category $record): int
    {
        $depth = 0;
        $parent = $record->parent;

        while ($parent !== null && $depth < 5) {
            $depth++;
            $parent = $parent->parent;
        }

        return $depth;
    }

    /** Zoradenie podľa stromu: hlavné kategórie podľa poradia, pod každou jej podkategórie. */
    public static function treeOrder($query)
    {
        $all = Category::query()->orderBy('position')->orderBy('id')->get(['id', 'parent_id']);
        $children = $all->groupBy(fn (Category $category) => (int) $category->parent_id);
        $ordered = [];
        $walk = function (int $parent) use (&$walk, &$ordered, $children): void {
            foreach ($children->get($parent, []) as $category) {
                $ordered[] = $category->id;
                $walk($category->id);
            }
        };
        $walk(0);

        if ($ordered === []) {
            return $query->orderBy('position');
        }

        return $query->orderByRaw('CASE '.collect($ordered)->map(fn (int $id, int $i) => 'WHEN id = '.$id.' THEN '.$i)->implode(' ').' ELSE '.count($ordered).' END');
    }

    /**
     * Upozornenia kategórie (zoznam aj hlavička detailu): prázdna kategória a chýbajúci preklad.
     *
     * @return list<array{text: string}>
     */
    public static function warnings(Category $record): array
    {
        $products = $record->products_count ?? $record->products()->count();
        $children = $record->children_count ?? $record->children()->count();

        return [
            ...($products === 0 && $children === 0 ? [['text' => __('catalog::admin.category.no_products_warning')]] : []),
            ...AdminColumns::missingTranslation($record),
        ];
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $key) => __('catalog::admin.category.'.$key);

        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('parent.parent')->withCount(['products', 'children']))
            ->columns([
                ImageColumn::make('image')->label('')->disk('public')->square()->imageSize(36)
                    ->defaultImageUrl(self::PLACEHOLDER_IMAGE)->extraCellAttributes(['data-mobile' => 'hidden']),
                // Názov odsadený podľa úrovne v strome; pod ním podkategórie alebo adresa.
                TextColumn::make('name')->label($t('name'))->weight('semibold')
                    ->formatStateUsing(fn (Category $record) => new HtmlString('<span class="admin-tree" style="--depth: '.self::depth($record).'">'.e($record->name).'</span>'))
                    ->description(fn (Category $record) => $record->children_count > 0
                        ? trans_choice('catalog::admin.category.children_count', $record->children_count, ['count' => $record->children_count])
                        : '/'.$record->slug)
                    ->searchable(query: fn ($query, string $search) => $query->where('name', 'like', '%'.$search.'%')),
                AdminColumns::usage('products_count', $t('products')),
                ToggleColumn::make('is_visible')->label($t('is_visible')),
                TextColumn::make('position')->label($t('position'))->sortable()->toggleable(isToggledHiddenByDefault: true),
                AdminColumns::warnings(fn (Category $record) => self::warnings($record)),
            ])
            // Predvolene v poradí stromu: rodič a pod ním jeho podkategórie.
            ->defaultSort(fn ($query) => self::treeOrder($query))
            ->reorderable('position')
            ->searchPlaceholder($t('search'))
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    DeleteAction::make(),
                ])->icon(Heroicon::EllipsisHorizontal)->color('gray'),
            ])
            ->paginated([25, 50, 100]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCategories::route('/'),
            'create' => CreateCategory::route('/create'),
            'edit' => EditCategory::route('/{record}/edit'),
        ];
    }

    public static function getGlobalSearchResultTitle(Model $record): string
    {
        return $record instanceof Category ? $record->pathName() : (string) $record->getKey();
    }
}
