<?php

namespace Modules\Pages\Filament\Resources\Pages;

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
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\Rules\Unique;
use Modules\Pages\Filament\Resources\Pages\Pages\CreatePage;
use Modules\Pages\Filament\Resources\Pages\Pages\EditPage;
use Modules\Pages\Filament\Resources\Pages\Pages\ListPages;
use Modules\Pages\Models\Page;
use UnitEnum;

class PageResource extends Resource
{
    protected static ?string $model = Page::class;

    // Slovenčina a čeština nepíšu názvy veľkými začiatočnými písmenami každého slova.
    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminGroup::Content;
    }

    public static function getModelLabel(): string
    {
        return __('pages::admin.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('pages::admin.plural');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('pages.manage') ?? false;
    }

    /**
     * @return array<string, string>
     */
    public static function roleOptions(): array
    {
        return collect([Page::ROLE_TERMS, Page::ROLE_PRIVACY, Page::ROLE_SHIPPING, Page::ROLE_CONTACT, Page::ROLE_ACCESSIBILITY])
            ->mapWithKeys(fn (string $role) => [$role => __('pages::admin.roles.'.$role)])
            ->all();
    }

    public static function form(Schema $schema): Schema
    {
        $t = fn (string $key) => __('pages::admin.'.$key);
        $h = fn (string $key) => __('pages::admin.help.'.$key);

        // Bočné záložky ako v návrhu: Obsah, Zobrazenie, SEO a adresa (riadkový formulár s popisom vľavo).
        return $schema->columns(1)->components([
            // Vzorová stránka (napr. obchodné podmienky) s miestami, ktoré ešte treba doplniť.
            Callout::make($t('placeholders_title'))
                ->description($t('placeholders_help'))
                ->warning()
                ->visible(fn (Get $get) => Page::containsPlaceholders(is_string($get('content')) ? $get('content') : null)),
            SideTabs::make('pageTabs', [
                'content' => SideTabs::tab('content', $t('tab_content'), Heroicon::OutlinedPencil, $h('tab_content'))->schema([
                    Section::make($t('tab_content'))->description($h('section_content'))->inlineLabel()->extraAttributes(['class' => 'admin-rows'])->schema([
                        TextInput::make('name')->label($t('name'))->belowLabel($h('name'))->required()->maxLength(160),
                        // Text (editor) alebo bloky (sekcie ako na úvodnej stránke). Iba prepínač zobrazenia, neukladá sa.
                        ToggleButtons::make('content_mode')->label($t('content'))->belowLabel($h('content'))
                            ->options(['text' => $t('content_mode_text'), 'blocks' => $t('content_mode_blocks')])
                            ->icons(['text' => Heroicon::OutlinedDocumentText, 'blocks' => Heroicon::OutlinedSquares2x2])
                            ->inline()->grouped()->live()->dehydrated(false)
                            ->extraFieldWrapperAttributes(['class' => 'admin-segmented-toggle'])
                            ->default('text')
                            ->helperText($h('content_mode'))
                            ->afterStateHydrated(function (ToggleButtons $component, Get $get): void {
                                $hasText = filled(strip_tags((string) $get('content')));
                                $component->state(! $hasText && filled($get('blocks')) ? 'blocks' : 'text');
                            }),
                        // Bloky sú v tej istej karte pod prepínačom (ako v návrhu).
                        Text::make($t('content_mode_text_kept'))
                            ->visible(fn (Get $get) => $get('content_mode') === 'blocks' && filled(strip_tags((string) $get('content')))),
                        BlockBuilder::make()->columnSpanFull()->inlineLabel(false)
                            ->visible(fn (Get $get) => $get('content_mode') === 'blocks'),
                    ]),
                    Section::make()->visible(fn (Get $get) => $get('content_mode') !== 'blocks')->schema([
                        RichText::make('content', 'pages')->hiddenLabel(),
                        Text::make($t('content_mode_blocks_kept'))
                            ->visible(fn (Get $get) => filled($get('blocks'))),
                    ]),
                ]),
                'display' => SideTabs::tab('display', $t('tab_display'), Heroicon::OutlinedEye, $h('tab_display'))->schema([
                    Section::make($t('tab_display'))->description($h('section_display'))->inlineLabel()->extraAttributes(['class' => 'admin-rows'])->schema([
                        Toggle::make('is_visible')->label($t('is_visible'))->belowLabel($h('is_visible'))->default(true),
                        Select::make('role')->label($t('role'))->belowLabel($t('role_help'))
                            ->options(self::roleOptions())
                            ->placeholder($t('role_none'))
                            ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule) => $rule)
                            ->native(false),
                        Toggle::make('show_in_footer')->label($t('show_in_footer_toggle'))->belowLabel($h('show_in_footer'))->default(true)->live(),
                        TextInput::make('position')->label($t('position'))->belowLabel($t('position_help'))
                            ->integer()->default(0)->minValue(0)
                            ->visible(fn (Get $get) => (bool) $get('show_in_footer')),
                    ]),
                    DisplayOptions::section()->collapsed(false),
                ]),
                'seo' => SideTabs::tab('seo', $t('tab_seo'), Heroicon::OutlinedGlobeAlt, $h('tab_seo'))->schema([
                    Section::make($t('tab_seo'))->description($h('section_seo'))->inlineLabel()->extraAttributes(['class' => 'admin-rows'])->schema([
                        TextInput::make('slug')->label($t('slug'))->belowLabel(__('catalog::admin.slug_help'))->maxLength(180)
                            ->rule('regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'),
                        TextInput::make('meta_title')->label($t('meta_title'))->belowLabel($h('meta_title'))->maxLength(70),
                        Textarea::make('meta_description')->label($t('meta_description'))->belowLabel($h('meta_description'))->rows(3)->maxLength(170),
                    ]),
                ]),
            ]),
            // Odstránenie pod záložkami (F-Stranka), nie v hlavičke.
            SideTabs::deleteLink(DeleteAction::make()->label($t('delete'))
                ->successRedirectUrl(fn () => self::getUrl('index')))
                ->visible(fn (?Page $record) => $record !== null),
        ]);
    }

    /** Počet blokov stránky v aktuálnom jazyku. */
    public static function blockCount(Page $record): int
    {
        $blocks = $record->blocks;

        return is_array($blocks) ? count($blocks) : 0;
    }

    /**
     * Upozornenia stránky (zoznam aj hlavička detailu): nedoplnený vzor, prázdna stránka, chýbajúci preklad.
     *
     * @return list<array{text: string, tone?: string, fix?: string, url?: string}>
     */
    public static function warnings(Page $record): array
    {
        $t = fn (string $key) => __('pages::admin.warnings.'.$key);
        $empty = blank(strip_tags((string) $record->content)) && self::blockCount($record) === 0;

        return [
            ...(Page::containsPlaceholders($record->content) ? [['text' => $t('placeholders'), 'fix' => $t('fix'), 'url' => self::getUrl('edit', ['record' => $record])]] : []),
            ...($empty ? [['text' => $t('empty'), 'fix' => $t('fix'), 'url' => self::getUrl('edit', ['record' => $record])]] : []),
            ...AdminColumns::missingTranslation($record),
        ];
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $key) => __('pages::admin.'.$key);

        return $table
            ->columns([
                AdminColumns::iconTile(Heroicon::OutlinedDocumentText),
                TextColumn::make('name')->label($t('column_page'))->weight('semibold')->searchable()
                    ->description(fn (Page $record) => '/'.trim((string) parse_url($record->url(), PHP_URL_PATH), '/')),
                TextColumn::make('role')->label($t('column_role'))
                    ->formatStateUsing(fn (?string $state) => new HtmlString('<span class="admin-chip is-standalone">'
                        .\Filament\Support\generate_icon_html(Heroicon::OutlinedShieldCheck)?->toHtml()
                        .e(__('pages::admin.roles.'.$state)).'</span>'))
                    ->placeholder('—')
                    ->extraCellAttributes(['data-mobile' => 'hidden']),
                TextColumn::make('content_kind')->label($t('content'))
                    ->state(fn (Page $record) => filled(strip_tags((string) $record->content)) || self::blockCount($record) === 0
                        ? $t('content_mode_text')
                        : $t('content_mode_blocks').' · '.self::blockCount($record))
                    ->icon(fn (Page $record) => filled(strip_tags((string) $record->content)) || self::blockCount($record) === 0 ? Heroicon::OutlinedDocumentText : Heroicon::OutlinedSquare3Stack3d)
                    ->iconColor('gray')
                    ->extraCellAttributes(['data-mobile' => 'hidden']),
                TextColumn::make('position')->label($t('column_footer'))
                    ->formatStateUsing(fn (Page $record) => $record->show_in_footer ? $record->position.'.' : __('admin.list.no'))
                    ->color(fn (Page $record) => $record->show_in_footer ? null : 'gray')
                    ->weight(fn (Page $record) => $record->show_in_footer ? 'semibold' : null)
                    ->alignCenter()
                    ->extraCellAttributes(['data-mobile' => 'hidden']),
                AdminColumns::warnings(fn (Page $record) => self::warnings($record))->extraCellAttributes(['data-mobile' => 'hidden']),
                ToggleColumn::make('is_visible')->label($t('is_visible_short'))->extraCellAttributes(['data-mobile' => 'hidden']),
                // Telefón: dlaždica (sivá pri skrytej stránke), názov, miesto v päte alebo upozornenie (F-M-Stranky).
                AdminColumns::mobileRow(
                    tile: fn (Page $record) => [...($record->is_visible ? ['bg' => '#eef2ff', 'fg' => '#4f46e5'] : ['bg' => '#f1f2f5', 'fg' => '#9ca3af']),
                        'icon' => \Filament\Support\generate_icon_html(Heroicon::OutlinedDocumentText)?->toHtml()],
                    title: fn (Page $record) => $record->name,
                    meta: fn (Page $record) => collect([
                        $record->is_visible ? null : $t('hidden_short'),
                        $record->show_in_footer ? __('pages::admin.footer_as', ['position' => $record->position]) : $t('not_in_footer'),
                    ])->filter()->implode(' · '),
                    warnings: fn (Page $record) => self::warnings($record),
                    group: fn (Page $record) => self::groupStart($record),
                ),
            ])
            ->searchPlaceholder($t('search'))
            ->defaultSort(fn ($query) => $query->orderByDesc('show_in_footer')->orderBy('position')->orderBy('id'))
            ->recordUrl(fn (Page $record) => self::getUrl('edit', ['record' => $record]))
            ->recordActions([
                ActionGroup::make([
                    EditAction::make()->url(fn (Page $record) => self::getUrl('edit', ['record' => $record])),
                    Action::make('view')->label($t('view'))->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                        ->url(fn (Page $record) => $record->url(), shouldOpenInNewTab: true)
                        ->visible(fn (Page $record) => $record->is_visible),
                    DeleteAction::make(),
                ])->icon(Heroicon::EllipsisHorizontal)->color('gray'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPages::route('/'),
            'create' => CreatePage::route('/create'),
            'edit' => EditPage::route('/{record}/edit'),
        ];
    }

    /** @var array{0: ?int, 1: ?int}|null prvá stránka v päte a prvá ostatná (podľa predvoleného poradia) */
    private static ?array $groupStarts = null;

    /** Nadpis skupiny nad prvou stránkou v päte a prvou ostatnou (telefón, F-M-Stranky). */
    private static function groupStart(Page $record): ?string
    {
        self::$groupStarts ??= [
            Page::query()->where('show_in_footer', true)->orderBy('position')->orderBy('id')->value('id'),
            Page::query()->where('show_in_footer', false)->orderBy('position')->orderBy('id')->value('id'),
        ];

        return match ($record->getKey()) {
            self::$groupStarts[0] => __('pages::admin.group_footer'),
            self::$groupStarts[1] => __('pages::admin.group_other'),
            default => null,
        };
    }
}
