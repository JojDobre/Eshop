<?php

namespace Modules\Pages\Filament\Resources\Pages;

use App\Filament\AdminGroup;
use App\Filament\Forms\BlockBuilder;
use App\Filament\Forms\DisplayOptions;
use App\Filament\Forms\RichText;
use App\Filament\Tables\MissingTranslationsColumn;
use BackedEnum;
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
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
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

        return $schema->columns(['default' => 1, 'lg' => 3])->components([
            // Vzorová stránka (napr. obchodné podmienky) s miestami, ktoré ešte treba doplniť.
            Callout::make($t('placeholders_title'))
                ->description($t('placeholders_help'))
                ->warning()
                ->columnSpanFull()
                ->visible(fn (Get $get) => Page::containsPlaceholders(is_string($get('content')) ? $get('content') : null)),
            Group::make()->columnSpan(['lg' => 2])->schema([
                Section::make()->schema([
                    TextInput::make('name')->label($t('name'))->required()->maxLength(160),
                    // Text (editor) alebo bloky (sekcie ako na úvodnej stránke). Iba prepínač zobrazenia, neukladá sa.
                    ToggleButtons::make('content_mode')->label($t('content'))
                        ->options(['text' => $t('content_mode_text'), 'blocks' => $t('content_mode_blocks')])
                        ->icons(['text' => Heroicon::OutlinedDocumentText, 'blocks' => Heroicon::OutlinedSquares2x2])
                        ->inline()->grouped()->live()->dehydrated(false)
                        ->default('text')
                        ->afterStateHydrated(function (ToggleButtons $component, Get $get): void {
                            $hasText = filled(strip_tags((string) $get('content')));
                            $component->state(! $hasText && filled($get('blocks')) ? 'blocks' : 'text');
                        }),
                    RichText::make('content', 'pages')->hiddenLabel()
                        ->visible(fn (Get $get) => $get('content_mode') !== 'blocks'),
                    Text::make($t('content_mode_blocks_kept'))
                        ->visible(fn (Get $get) => $get('content_mode') !== 'blocks' && filled($get('blocks'))),
                    Text::make($t('content_mode_text_kept'))
                        ->visible(fn (Get $get) => $get('content_mode') === 'blocks' && filled(strip_tags((string) $get('content')))),
                    BlockBuilder::make()
                        ->visible(fn (Get $get) => $get('content_mode') === 'blocks'),
                ]),
                DisplayOptions::section(),
                Section::make($t('seo'))->collapsed()->schema([
                    TextInput::make('slug')->label($t('slug'))->hintIcon(Heroicon::OutlinedInformationCircle, __('catalog::admin.slug_help'))->maxLength(180)
                        ->rule('regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'),
                    TextInput::make('meta_title')->label($t('meta_title'))->maxLength(70),
                    Textarea::make('meta_description')->label($t('meta_description'))->rows(2)->maxLength(170),
                ]),
            ]),
            Group::make()->schema([
                Section::make()->schema([
                    Toggle::make('is_visible')->label($t('is_visible'))->default(true),
                    Select::make('role')->label($t('role'))->helperText($t('role_help'))
                        ->options(self::roleOptions())
                        ->placeholder($t('role_none'))
                        ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule) => $rule)
                        ->native(false),
                ]),
                Section::make($t('footer_link'))->schema([
                    Toggle::make('show_in_footer')->label($t('show_in_footer_toggle'))->default(true)->live(),
                    TextInput::make('position')->label($t('position'))->hintIcon(Heroicon::OutlinedInformationCircle, $t('position_help'))
                        ->integer()->default(0)->minValue(0)
                        ->visible(fn (Get $get) => (bool) $get('show_in_footer')),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $key) => __('pages::admin.'.$key);

        return $table
            ->columns([
                TextColumn::make('name')->label($t('name'))
                    ->description(fn (Page $record) => $record->role ? __('pages::admin.roles.'.$record->role) : null),
                MissingTranslationsColumn::make(),
                IconColumn::make('show_in_footer')->label($t('show_in_footer'))->boolean(),
                ToggleColumn::make('is_visible')->label($t('is_visible')),
                TextColumn::make('updated_at')->label($t('updated_at'))->dateTime()->sortable(),
            ])
            ->defaultSort('position')
            ->reorderable('position')
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    DeleteAction::make(),
                ])->icon(Heroicon::EllipsisHorizontal)->color('gray'),
            ])
            ->paginated(false);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPages::route('/'),
            'create' => CreatePage::route('/create'),
            'edit' => EditPage::route('/{record}/edit'),
        ];
    }
}
