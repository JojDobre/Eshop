<?php

namespace Modules\Catalog\Filament\Resources\Categories;

use App\Core\Content\ShopLocales;
use App\Filament\AdminGroup;
use App\Filament\Forms\BlockBuilder;
use App\Filament\Forms\DisplayOptions;
use App\Filament\Forms\RichText;
use App\Filament\Forms\SideTabs;
use App\Filament\Tables\AdminColumns;
use BackedEnum;
use Filament\Actions\Action;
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
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Modules\Catalog\CustomFields\CustomField;
use Modules\Catalog\CustomFields\CustomFieldsSection;
use Modules\Catalog\Filament\Resources\Categories\Pages\CreateCategory;
use Modules\Catalog\Filament\Resources\Categories\Pages\EditCategory;
use Modules\Catalog\Filament\Resources\Categories\Pages\ListCategories;
use Modules\Catalog\Filament\Resources\Products\ProductResource;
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
                        RichText::description('description', 'categories')->label($t('description'))->belowLabel($h('description')),
                        Toggle::make('is_visible')->label($t('is_visible'))->belowLabel($h('is_visible'))->default(true),
                        // Spoločné minimum pre všetky produkty kategórie a jej podkategórií (druhy sa dajú kombinovať).
                        TextInput::make('min_quantity')->label($t('min_quantity'))
                            ->belowLabel($h('min_quantity'))
                            ->extraAttributes(['class' => 'admin-field-short'])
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
                'seo' => SideTabs::tab('seo', $t('tab_seo'), Heroicon::OutlinedGlobeAlt, $h('tab_seo'), short: $t('tab_seo_short'))->schema([
                    Section::make($t('tab_seo'))->description($h('tab_seo'))->inlineLabel()->extraAttributes(['class' => 'admin-rows'])->schema([
                        TextInput::make('slug')->label($t('slug'))->belowLabel(__('catalog::admin.slug_help'))->maxLength(180)
                            ->rule('regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'),
                        TextInput::make('meta_title')->label(__('catalog::admin.meta_title'))->belowLabel($h('meta_title'))->maxLength(70),
                        Textarea::make('meta_description')->label(__('catalog::admin.meta_description'))->belowLabel($h('meta_description'))->rows(3)->maxLength(170),
                    ]),
                ]),
                'translations' => SideTabs::translationsTab()->visible(fn (?Category $record, $livewire) => $record !== null && method_exists($livewire, 'translationTabState') && app(ShopLocales::class)->isMultilingual()),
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
            SideTabs::deleteLink(DeleteAction::make()->label($t('delete'))
                ->successRedirectUrl(fn () => self::getUrl('index')))
                ->visible(fn (?Category $record) => $record !== null),
        ]);
    }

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
     * Upozornenia kategórie (zoznam aj hlavička detailu): prázdna kategória, chýbajúci obrázok a preklad.
     *
     * @return list<array{text: string, fix?: string, url?: string}>
     */
    public static function warnings(Category $record): array
    {
        $t = fn (string $key) => __('catalog::admin.category.'.$key);
        $products = $record->products_count ?? $record->products()->count();
        $children = $record->children_count ?? $record->children()->count();
        $edit = self::getUrl('edit', ['record' => $record]);

        return [
            ...(blank($record->image) ? [['text' => $t('no_image_warning'), 'fix' => $t('upload_image'), 'url' => $edit]] : []),
            ...AdminColumns::missingTranslation($record, url: $edit),
            ...($products === 0 && $children === 0 ? [['text' => $t('no_products_warning'), 'fix' => $t('assign_products'), 'url' => ProductResource::getUrl('index')]] : []),
        ];
    }

    /** ID kategórií s upozornením (záložka „S upozornením“ a podnadpis). */
    public static function warningIds(): array
    {
        return Category::query()->withCount(['products', 'children'])->get()
            ->filter(fn (Category $category) => self::warnings($category) !== [])
            ->modelKeys();
    }

    /** ID všetkých nadradených kategórií (zbalenie rodiča skryje celý podstrom). */
    public static function ancestorIds(Category $record): array
    {
        $ids = [];
        $parent = $record->parent;

        while ($parent !== null && count($ids) < 5) {
            $ids[] = $parent->getKey();
            $parent = $parent->parent;
        }

        return $ids;
    }

    /** Adresa kategórie v obchode s nadradenými („/kuchyna/kava-a-caj“). */
    public static function pathLabel(Category $record): string
    {
        $slugs = [$record->slug];
        $parent = $record->parent;

        while ($parent !== null && count($slugs) < 6) {
            array_unshift($slugs, $parent->slug);
            $parent = $parent->parent;
        }

        return '/'.implode('/', $slugs);
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $key) => __('catalog::admin.category.'.$key);

        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('parent.parent.parent')->withCount(['products', 'children']))
            ->columns([
                AdminColumns::dragHandle(),
                // Šípka rozbalenia, dlaždica s obrázkom, názov a podkategórie alebo adresa, rýchla akcia „+ Podkategória“.
                ViewColumn::make('name')->label($t('column_name'))
                    ->view('catalog::filament.tables.category-name')
                    ->searchable(query: fn ($query, string $search) => $query->where('name', 'like', '%'.$search.'%'))
                    ->extraCellAttributes(['data-mobile' => 'hidden']),
                AdminColumns::usage('products_count', $t('products'))
                    ->extraCellAttributes(['class' => 'admin-cat-cell', 'data-mobile' => 'hidden'])
                    ->toggleable()->width('9.5rem'),
                // Prepínač s textom „Viditeľná / Skrytá“ (F-Kategorie); na tablete je namiesto neho štítok pri názve.
                ToggleColumn::make('is_visible')->label($t('in_shop'))
                    ->extraCellAttributes(['class' => 'admin-cat-cell admin-cat-visible', 'data-mobile' => 'hidden',
                        'style' => "--admin-on: '".addslashes($t('visible'))."'; --admin-off: '".addslashes($t('hidden'))."'"])
                    ->toggleable()->width('10.125rem')->visibleFrom('xl'),
                AdminColumns::warnings(fn (Category $record) => self::warnings($record))->width('7.625rem'),
                ViewColumn::make('admin_mobile')->label('')
                    ->view('catalog::filament.tables.category-mobile')
                    ->extraHeaderAttributes(['class' => 'admin-mrow-cell'])
                    ->extraCellAttributes(['class' => 'admin-mrow-cell', 'data-mobile' => 'primary']),
            ])
            // Riadok nesie ID nadradených (zbalenie rodiča ho skryje) a vlastné ID (otočenie šípky).
            ->recordClasses(fn (Category $record) => ['admin-cat-row', 'admin-cat-row-'.$record->getKey(),
                ...array_map(fn (int $id) => 'admin-cat-in-'.$id, self::ancestorIds($record))])
            // Predvolene v poradí stromu: rodič a pod ním jeho podkategórie.
            ->defaultSort(fn ($query) => self::treeOrder($query))
            ->reorderable('position')
            ->searchPlaceholder($t('search'))
            ->filters([
                SelectFilter::make('parent_id')->label($t('parent'))
                    ->options(fn () => Category::query()->whereHas('children')->with('parent.parent')->get()
                        ->mapWithKeys(fn (Category $category) => [$category->getKey() => $category->pathName()])->all())
                    ->query(fn ($query, array $data) => filled($data['value'] ?? null)
                        ? $query->where(fn ($query) => $query->whereKey($data['value'])->orWhere('parent_id', $data['value']))
                        : $query),
            ])
            ->recordActions([
                ActionGroup::make([
                    ActionGroup::make([
                        EditAction::make()->icon(Heroicon::OutlinedPencilSquare)->color('gray'),
                        Action::make('addChild')->label($t('add_child'))->icon(Heroicon::OutlinedPlus)->color('gray')
                            ->url(fn (Category $record) => self::getUrl('create', ['parent' => $record->getKey()])),
                        Action::make('showProducts')->label($t('show_products'))->icon(Heroicon::OutlinedCube)->color('gray')
                            ->url(fn (Category $record) => ProductResource::getUrl('index', ['filters' => ['categories' => ['values' => [$record->getKey()]]]])),
                        Action::make('openInShop')->label($t('open_in_shop'))->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                            ->url(fn (Category $record) => $record->url(), shouldOpenInNewTab: true),
                    ])->dropdown(false),
                    DeleteAction::make(),
                ])->icon(Heroicon::EllipsisHorizontal)->color('gray'),
            ])
            ->paginated(false);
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
