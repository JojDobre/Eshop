<?php

namespace Modules\Catalog\Filament\Resources\Categories;

use App\Filament\AdminGroup;
use App\Filament\Forms\BlockBuilder;
use App\Filament\Forms\DisplayOptions;
use App\Filament\Forms\RichText;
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
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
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

        return $schema->columns(['default' => 1, 'lg' => 3])->components([
            Group::make()->columnSpan(['lg' => 2])->schema([
                Section::make()->schema([
                    TextInput::make('name')->label($t('name'))->required()->maxLength(160),
                    RichText::make('description', 'categories')->label($t('description')),
                ]),
                CustomFieldsSection::make(CustomField::CATEGORY),
                DisplayOptions::section(category: true),
                BlockBuilder::section(__('admin.blocks.category_help')),
                Section::make(__('catalog::admin.seo'))->collapsed()->schema([
                    TextInput::make('slug')->label($t('slug'))->hintIcon(Heroicon::OutlinedInformationCircle, __('catalog::admin.slug_help'))->maxLength(180)
                        ->rule('regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'),
                    TextInput::make('meta_title')->label(__('catalog::admin.meta_title'))->maxLength(70),
                    Textarea::make('meta_description')->label(__('catalog::admin.meta_description'))->rows(2)->maxLength(170),
                ]),
            ]),
            Group::make()->schema([
                Section::make()->schema([
                    Toggle::make('is_visible')->label($t('is_visible'))->default(true),
                    FileUpload::make('image')->label($t('image'))
                        ->disk('public')->directory('categories')->visibility('public')
                        ->image()->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
                        ->maxSize(4096)->imageResizeTargetWidth('1600')->imageResizeMode('contain'),
                    Select::make('parent_id')
                        ->label($t('parent'))
                        ->placeholder($t('no_parent'))
                        ->options(fn (?Category $record) => Category::query()
                            ->when($record, fn ($query) => $query->whereNotIn('id', $record->descendantIdsWithSelf()))
                            ->with('parent.parent')
                            ->get()
                            ->mapWithKeys(fn (Category $category) => [$category->id => $category->pathName()])
                            ->sort())
                        ->searchable(),
                    TextInput::make('position')->label($t('position'))->numeric()->default(0)->minValue(0),
                    // Spoločné minimum pre všetky produkty kategórie a jej podkategórií (druhy sa dajú kombinovať).
                    TextInput::make('min_quantity')->label(__('catalog::admin.min_quantity.label'))
                        ->hintIcon(Heroicon::OutlinedInformationCircle, __('catalog::admin.min_quantity.category_help'))
                        ->integer()->minValue(1)->maxValue(9999)->suffix(__('catalog::admin.min_quantity.suffix')),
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
                AdminColumns::warnings(fn (Category $record) => [
                    ...($record->products_count === 0 && $record->children_count === 0 ? [['text' => $t('no_products_warning')]] : []),
                    ...AdminColumns::missingTranslation($record),
                ]),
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
