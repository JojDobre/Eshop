<?php

namespace Modules\Blog\Filament\Resources\PostCategories;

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
use Filament\Resources\Resource;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use Modules\Blog\Filament\Resources\PostCategories\Pages\ManagePostCategories;
use Modules\Blog\Filament\Resources\Posts\PostResource;
use Modules\Blog\Models\PostCategory;
use UnitEnum;

class PostCategoryResource extends Resource
{
    protected static ?string $model = PostCategory::class;

    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFolder;

    protected static ?int $navigationSort = 31;

    protected static ?string $slug = 'blog/categories';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminGroup::Content;
    }

    public static function getModelLabel(): string
    {
        return __('blog::admin.category');
    }

    public static function getPluralModelLabel(): string
    {
        return __('blog::admin.categories');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('blog.manage') ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        $t = fn (string $key) => __('blog::admin.'.$key);

        return $schema->columns(1)->components([
            // „N článkov · Zobraziť články“ (F-BlogKategorie): odkaz otvorí Články filtrované na kategóriu.
            Text::make(fn (?PostCategory $record) => $record === null ? '' : new HtmlString(
                '<span>'.e(trans_choice('blog::admin.posts_count', $count = $record->posts()->count(), ['count' => $count])).'</span>'
                .($count > 0 ? '<a class="admin-link" href="'.e(PostResource::getUrl('index', ['filters' => ['blog_category_id' => ['value' => $record->id]]])).'">'.e($t('show_posts')).'</a>' : '')
            ))
                ->visible(fn (?PostCategory $record) => $record !== null)
                ->extraAttributes(['class' => 'admin-editor-info']),
            TextInput::make('name')->label($t('name'))->required()->maxLength(120),
            TextInput::make('slug')->label($t('slug'))->maxLength(140)->rule('regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'),
            Textarea::make('description')->label($t('description'))->rows(3)->maxLength(1000),
            // Preklady názvu ako riadky s „Preložiť automaticky“, preklady popisu v zbalenej sekcii.
            TranslationFields::rows('name', fn (string $name) => TextInput::make($name)->maxLength(120), heading: $t('name_translations')),
            TranslationFields::section([
                'description' => fn (string $name) => Textarea::make($name)->label($t('description'))->rows(3)->maxLength(1000),
            ], collapsedRow: true),
        ]);
    }

    /**
     * Upozornenia kategórie: bez článkov a chýbajúci preklad.
     *
     * @return list<array{text: string, tone?: string}>
     */
    public static function warnings(PostCategory $record): array
    {
        $posts = $record->posts_count ?? $record->posts()->count();

        return [
            ...($posts === 0 ? [['text' => __('blog::admin.warnings.no_posts')]] : []),
            ...AdminColumns::missingTranslation($record),
        ];
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $key) => __('blog::admin.'.$key);

        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('posts'))
            ->columns([
                AdminColumns::iconTile(Heroicon::OutlinedFolder),
                TextColumn::make('name')->label($t('category_column'))->weight('semibold')
                    ->searchable(query: fn ($query, string $search) => $query->where('name', 'like', '%'.$search.'%'))
                    ->description(fn (PostCategory $record) => '/'.trim((string) parse_url($record->url(), PHP_URL_PATH), '/')),
                AdminColumns::usage('posts_count', $t('posts'), 'blog::admin.posts_count')
                    ->formatStateUsing(fn ($state) => trans_choice('blog::admin.posts_count', (int) $state))
                    ->extraCellAttributes(['data-mobile' => 'hidden'], merge: true),
                AdminColumns::warnings(fn (PostCategory $record) => self::warnings($record))->extraCellAttributes(['data-mobile' => 'hidden']),
                // Telefón: dlaždica, názov, počet článkov alebo upozornenie (F-M-BlogKategorie).
                AdminColumns::mobileRow(
                    tile: fn () => ['bg' => '#eef2ff', 'fg' => '#4f46e5',
                        'icon' => \Filament\Support\generate_icon_html(Heroicon::OutlinedFolder)?->toHtml()],
                    title: fn (PostCategory $record) => $record->name,
                    meta: fn (PostCategory $record) => trans_choice('blog::admin.posts_count', (int) $record->posts_count),
                    warnings: fn (PostCategory $record) => self::warnings($record),
                ),
            ])
            ->searchPlaceholder($t('search_category'))
            ->defaultSort('position')
            ->reorderable('position')
            ->recordActions([
                ActionGroup::make([
                    EditAction::make()->mutateRecordDataUsing(fn (array $data, PostCategory $record) => FillsContentTranslations::contentTranslationsForForm($record, $data)),
                    DeleteAction::make(),
                ])->icon(Heroicon::EllipsisHorizontal)->color('gray'),
            ])
            ->paginated(false);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePostCategories::route('/')];
    }

    /** V menu pod položkou „PostResource“ (zobrazí sa po jej otvorení), aby bolo hlavné menu krátke. */
    public static function getNavigationParentItem(): ?string
    {
        return PostResource::getNavigationLabel();
    }
}
