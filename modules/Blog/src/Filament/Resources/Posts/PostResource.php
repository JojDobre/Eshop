<?php

namespace Modules\Blog\Filament\Resources\Posts;

use App\Filament\AdminGroup;
use App\Filament\Forms\BlockBuilder;
use App\Filament\Forms\SideTabs;
use App\Filament\Tables\AdminColumns;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use Modules\Blog\Filament\Resources\Posts\Pages\CreatePost;
use Modules\Blog\Filament\Resources\Posts\Pages\EditPost;
use Modules\Blog\Filament\Resources\Posts\Pages\ListPosts;
use Modules\Blog\Models\Post;
use UnitEnum;

class PostResource extends Resource
{
    protected static ?string $model = Post::class;

    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static ?int $navigationSort = 30;

    protected static ?string $slug = 'blog/posts';

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminGroup::Content;
    }

    public static function getNavigationLabel(): string
    {
        return __('blog::admin.nav');
    }

    public static function getModelLabel(): string
    {
        return __('blog::admin.post');
    }

    public static function getPluralModelLabel(): string
    {
        return __('blog::admin.posts');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('blog.manage') ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        $t = fn (string $key) => __('blog::admin.'.$key);
        $h = fn (string $key) => __('blog::admin.help.'.$key);
        $rows = fn (string $title, string $description) => Section::make($title)->description($description)->inlineLabel()->extraAttributes(['class' => 'admin-rows']);

        // Bočné záložky ako v návrhu: Obsah, Zverejnenie, Zaradenie, SEO a adresa.
        return $schema->columns(1)->components([
            SideTabs::make('postTabs', [
                'content' => SideTabs::tab('content', $t('tab_content'), Heroicon::OutlinedPencil, $h('tab_content'))->schema([
                    $rows($t('tab_content'), $h('section_content'))->schema([
                        TextInput::make('name')->label($t('name'))->belowLabel($h('name'))->required()->maxLength(200),
                        Textarea::make('excerpt')->label($t('excerpt'))->belowLabel($t('excerpt_help'))->rows(3)->maxLength(500),
                        // Bloky článku v tej istej karte ako riadok „Obsah článku“ (ako v návrhu).
                        BlockBuilder::make()->hiddenLabel(false)->label($t('blocks_label'))->belowLabel($t('blocks_help')),
                    ]),
                ]),
                'publishing' => SideTabs::tab('publishing', $t('tab_publishing'), Heroicon::OutlinedCalendar, $h('tab_publishing'))->schema([
                    $rows($t('tab_publishing'), $h('section_publishing'))->schema([
                        Select::make('status')->label($t('status'))->belowLabel($h('status'))
                            ->options([Post::DRAFT => $t('statuses.draft'), Post::PUBLISHED => $t('statuses.published')])
                            ->default(Post::DRAFT)->selectablePlaceholder(false)->native(false),
                        DateTimePicker::make('published_at')->label($t('published_at'))->belowLabel($t('published_at_help'))->seconds(false),
                        Select::make('author_id')->label($t('author'))->belowLabel($h('author'))
                            ->options(fn () => User::query()->orderBy('name')->pluck('name', 'id')->all())
                            ->default(fn () => auth()->id()),
                        FileUpload::make('cover_image')->label($t('cover_image'))->belowLabel($h('cover_image'))
                            ->disk('public')->directory('blog')->visibility('public')
                            ->image()->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
                            ->maxSize(8192)->imageResizeTargetWidth('2000')->imageResizeMode('contain')->imageResizeUpscale(false),
                        Toggle::make('comments_enabled')->label($t('comments_enabled'))->belowLabel($h('comments_enabled'))->default(true),
                        Toggle::make('is_pinned')->label($t('is_pinned'))->belowLabel($t('is_pinned_help'))->default(false),
                    ]),
                ]),
                'classification' => SideTabs::tab('classification', $t('tab_classification'), Heroicon::OutlinedFolder, $h('tab_classification'))->schema([
                    $rows($t('tab_classification'), $t('links_help'))->schema([
                        Select::make('blog_category_id')->label($t('category'))->belowLabel($h('category'))->relationship('category', 'id')
                            ->getOptionLabelFromRecordUsing(fn ($record) => $record->name)->preload(),
                        Select::make('tags')->label($t('tags'))->belowLabel($h('tags'))->relationship('tags', 'id')
                            ->getOptionLabelFromRecordUsing(fn ($record) => $record->name)->multiple()->preload()
                            ->createOptionForm([TextInput::make('name')->label($t('name'))->required()->maxLength(80)]),
                        Select::make('products')->label($t('products'))->belowLabel($h('products'))->relationship('products', 'id')
                            ->getOptionLabelFromRecordUsing(fn ($record) => $record->name)->multiple()->searchable()->preload(),
                        Select::make('catalogCategories')->label($t('catalog_categories'))->belowLabel($h('catalog_categories'))->relationship('catalogCategories', 'id')
                            ->getOptionLabelFromRecordUsing(fn ($record) => $record->pathName())->multiple()->searchable()->preload(),
                    ]),
                ]),
                'seo' => SideTabs::tab('seo', $t('tab_seo'), Heroicon::OutlinedGlobeAlt, $h('tab_seo'))->schema([
                    $rows($t('tab_seo'), $h('section_seo'))->schema([
                        TextInput::make('slug')->label($t('slug'))->belowLabel(__('catalog::admin.slug_help'))->maxLength(200)
                            ->rule('regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'),
                        TextInput::make('meta_title')->label(__('catalog::admin.meta_title'))->belowLabel($h('meta_title'))->maxLength(70),
                        Textarea::make('meta_description')->label(__('catalog::admin.meta_description'))->belowLabel($h('meta_description'))->rows(3)->maxLength(170),
                    ]),
                ]),
            ]),
            // Odstránenie pod záložkami (F-Clanok), nie v hlavičke.
            SideTabs::deleteLink(DeleteAction::make()->label(__('blog::admin.delete'))
                ->successRedirectUrl(fn () => self::getUrl('index')))
                ->visible(fn (?Post $record) => $record !== null),
        ]);
    }

    /** Stav článku pre zobrazenie: zverejnený, naplánovaný alebo koncept. */
    public static function displayStatus(Post $record): string
    {
        return $record->isScheduled() ? 'scheduled' : $record->status;
    }

    /**
     * Upozornenia článku (zoznam aj hlavička detailu).
     *
     * @return list<array{text: string, tone?: string, fix?: string, url?: string}>
     */
    public static function warnings(Post $record): array
    {
        $t = fn (string $key) => __('blog::admin.warnings.'.$key);
        $url = self::getUrl('edit', ['record' => $record]);

        return [
            ...(blank($record->cover_image) ? [['text' => $t('no_cover'), 'fix' => $t('fix'), 'url' => $url.'?tab=publishing']] : []),
            ...(blank($record->excerpt) ? [['text' => $t('no_excerpt'), 'fix' => $t('fix'), 'url' => $url]] : []),
            ...($record->blockList() === [] ? [['text' => $t('no_content'), 'fix' => $t('fix'), 'url' => $url]] : []),
            ...AdminColumns::missingTranslation($record),
        ];
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $key) => __('blog::admin.'.$key);
        $tones = ['published' => 'is-success', 'scheduled' => 'is-info', 'draft' => 'is-gray'];

        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['category', 'author'])
                ->withCount(['comments', 'comments as pending_comments_count' => fn ($query) => $query->where('is_approved', false)]))
            ->columns([
                AdminColumns::thumb(fn (Post $record) => $record->coverUrl(), Heroicon::OutlinedPhoto),
                TextColumn::make('name')->label($t('post'))->weight('semibold')
                    ->searchable(query: fn ($query, string $search) => $query->where('name', 'like', '%'.$search.'%'))
                    ->description(fn (Post $record) => collect([$record->category?->name, $record->author?->name])->filter()->implode(' · ') ?: null)
                    ->icon(fn (Post $record) => $record->is_pinned ? Heroicon::OutlinedMapPin : null)->iconPosition('after')->iconColor('primary')
                    ->extraCellAttributes(['data-mobile' => 'hidden']),
                TextColumn::make('status')->label($t('status'))
                    ->state(fn (Post $record) => self::displayStatus($record))
                    ->formatStateUsing(fn (string $state) => new HtmlString('<span class="admin-pill admin-pill-dot '.($tones[$state] ?? 'is-gray').'">'.e($t('statuses.'.$state)).'</span>'))
                    ->extraCellAttributes(['data-mobile' => 'hidden']),
                TextColumn::make('published_at')->label($t('published_at'))->sortable()->placeholder('—')
                    ->formatStateUsing(fn (Post $record) => $record->published_at?->format(self::displayStatus($record) === 'scheduled' ? 'j. n. Y H:i' : 'j. n. Y'))
                    ->extraCellAttributes(['data-mobile' => 'hidden']),
                TextColumn::make('comments_count')->label($t('comments'))
                    ->formatStateUsing(fn (Post $record) => (int) $record->pending_comments_count > 0
                        ? new HtmlString('<span class="admin-pill is-warning">'.e(trans_choice('blog::admin.pending_count', (int) $record->pending_comments_count, ['count' => (int) $record->pending_comments_count])).'</span>')
                        : ((int) $record->comments_count ?: '—'))
                    ->color('gray')
                    ->extraCellAttributes(['data-mobile' => 'hidden']),
                AdminColumns::warnings(fn (Post $record) => self::warnings($record))->extraCellAttributes(['data-mobile' => 'hidden']),
                // Telefón: obrázok, názov, dátum alebo upozornenie a čipy kategórie a komentárov (F-M-Clanky).
                ViewColumn::make('admin_mobile')->label('')->view('blog::filament.tables.post-row')
                    ->extraHeaderAttributes(['class' => 'admin-mrow-cell'])
                    ->extraCellAttributes(['class' => 'admin-mrow-cell', 'data-mobile' => 'primary']),
            ])
            ->extraAttributes(['class' => 'admin-posts-table'])
            ->searchPlaceholder($t('search'))
            ->defaultSort('published_at', 'desc')
            ->recordUrl(fn (Post $record) => self::getUrl('edit', ['record' => $record]))
            ->filters([
                SelectFilter::make('blog_category_id')->label($t('category'))->relationship('category', 'id')
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->name),
                SelectFilter::make('author_id')->label($t('author'))
                    ->options(fn () => User::query()->orderBy('name')->pluck('name', 'id')->all()),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make()->url(fn (Post $record) => self::getUrl('edit', ['record' => $record])),
                    Action::make('view')->label($t('preview'))->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                        ->url(fn (Post $record) => $record->isPublished() ? $record->url() : $record->previewUrl(), shouldOpenInNewTab: true),
                    DeleteAction::make(),
                ])->icon(Heroicon::EllipsisHorizontal)->color('gray'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPosts::route('/'),
            'create' => CreatePost::route('/create'),
            'edit' => EditPost::route('/{record}/edit'),
        ];
    }
}
