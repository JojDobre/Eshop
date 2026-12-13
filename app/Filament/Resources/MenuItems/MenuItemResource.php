<?php

namespace App\Filament\Resources\MenuItems;

use App\Core\Menus\MenuLinkTypes;
use App\Core\Themes\Theme;
use App\Core\Themes\ThemeManager;
use App\Filament\AdminGroup;
use App\Filament\Concerns\FillsContentTranslations;
use App\Filament\Forms\TranslationFields;
use App\Filament\Pages\Themes;
use App\Filament\Resources\MenuItems\Pages\ManageMenuItems;
use App\Filament\Tables\AdminColumns;
use App\Models\MenuItem;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * Ponuky (menu) v miestach, ktoré určuje šablóna vzhľadu (napr. hlavička, päta).
 */
class MenuItemResource extends Resource
{
    protected static ?string $model = MenuItem::class;

    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBars3;

    protected static ?int $navigationSort = 20;

    protected static ?string $slug = 'menus';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminGroup::Content;
    }

    public static function getModelLabel(): string
    {
        return __('admin.menus.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.menus.plural');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('settings.manage') ?? false;
    }

    /**
     * Miesta na ponuky v aktívnej šablóne.
     *
     * @return array<string, string>
     */
    public static function locations(): array
    {
        return collect(app(ThemeManager::class)->menus())->map(fn (array $labels, string $key) => Theme::label($labels, $key))->all();
    }

    /**
     * @return array<string, string>
     */
    public static function types(): array
    {
        return ['url' => __('admin.menus.types.url'), ...collect(app(MenuLinkTypes::class)->all())->map(fn ($type) => Str::ucfirst(($type->label)()))->all()];
    }

    public static function form(Schema $schema): Schema
    {
        $t = fn (string $key) => __('admin.menus.'.$key);

        return $schema->columns(2)->components([
            Select::make('location')->label($t('location'))->options(fn () => self::locations())->required()->native(false)->live()
                ->default(fn () => array_key_first(self::locations())),
            Select::make('parent_id')->label($t('parent'))->placeholder($t('no_parent'))
                ->options(fn (Get $get, ?MenuItem $record) => MenuItem::query()->where('location', $get('location'))->whereNull('parent_id')
                    ->when($record, fn ($query) => $query->whereKeyNot($record->id))
                    ->ordered()->get()->mapWithKeys(fn (MenuItem $item) => [$item->id => self::title($item)])->all()),
            // Druh odkazu ako prepínač (Vlastná adresa, Stránka, Kategória, …) podľa návrhu.
            ToggleButtons::make('type')->label($t('type'))->options(fn () => self::types())->default('url')->required()->live()
                ->inline()->grouped()->columnSpanFull()
                ->afterStateUpdated(fn (Set $set) => $set('target', null)),
            Select::make('target')->label($t('target'))
                ->options(fn (Get $get) => ($type = app(MenuLinkTypes::class)->find((string) $get('type'))) ? ($type->options)() : [])
                ->searchable()->required()
                ->visible(fn (Get $get) => $get('type') !== 'url')
                ->columnSpanFull()
                ->key('target-select'),
            TextInput::make('target')->label($t('url'))->helperText($t('url_help'))->required()->maxLength(255)->columnSpanFull()
                ->rule('regex:/^(https?:\/\/|\/|#|mailto:|tel:)/')
                ->visible(fn (Get $get) => $get('type') === 'url')
                ->key('target-url'),
            TextInput::make('label')->label($t('label_field'))->helperText($t('label_help'))->maxLength(120)->columnSpanFull()
                ->required(fn (Get $get) => $get('type') === 'url'),
            Toggle::make('new_window')->label($t('new_window'))->helperText($t('new_window_help'))->columnSpanFull(),
            TranslationFields::section([
                'label' => fn (string $name) => TextInput::make($name)->label($t('label_field'))->maxLength(120),
            ]),
        ]);
    }

    /** Ikona podľa druhu odkazu (kategória, stránka, vlastná adresa…). */
    public static function typeIcon(string $type): Heroicon
    {
        return match ($type) {
            'category' => Heroicon::OutlinedTag,
            'product' => Heroicon::OutlinedCube,
            'page' => Heroicon::OutlinedDocumentText,
            'blog_category' => Heroicon::OutlinedFolder,
            'blog_post' => Heroicon::OutlinedNewspaper,
            default => Heroicon::OutlinedLink,
        };
    }

    /** Popis pod názvom: druh odkazu a pri vlastnej adrese aj adresa („Vlastná adresa · /blog“). */
    public static function describe(MenuItem $item): string
    {
        $type = self::types()[$item->type] ?? $item->type;

        if ($item->type === 'url') {
            return $type.' · '.$item->target;
        }

        // Pri vlastnom názve pripomenie aj názov cieľa (napr. „Kategória · Sirupy a med“).
        $target = ($found = app(MenuLinkTypes::class)->find($item->type)) ? (($found->options)()[(string) $item->target] ?? null) : null;

        return filled($item->label) && filled($target) && $target !== (string) $item->label ? $type.' · '.$target : $type;
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $key) => __('admin.menus.'.$key);

        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('parent'))
            ->columns([
                ViewColumn::make('type_icon')->label('')
                    ->state(fn (MenuItem $record) => self::typeIcon($record->type))
                    ->view('filament.tables.icon-tile')
                    ->width('1%')
                    ->extraCellAttributes(fn (MenuItem $record) => ['class' => $record->parent_id ? 'admin-tree-child' : null]),
                TextColumn::make('label')->label($t('label_field'))->weight('semibold')
                    ->state(fn (MenuItem $record) => self::title($record))
                    ->description(fn (MenuItem $record) => self::describe($record))
                    ->icon(fn (MenuItem $record) => $record->new_window ? Heroicon::OutlinedArrowTopRightOnSquare : null)->iconPosition('after')->iconColor('gray'),
                // Telefón: dlaždica podľa druhu odkazu, názov a druh; podpoložky odsadené (F-M-Menu).
                AdminColumns::mobileRow(
                    tile: fn (MenuItem $record) => ['bg' => '#f1f2f5', 'fg' => '#4b5563',
                        'icon' => \Filament\Support\generate_icon_html(self::typeIcon($record->type))?->toHtml()],
                    title: fn (MenuItem $record) => self::title($record),
                    meta: fn (MenuItem $record) => self::types()[$record->type] ?? $record->type,
                ),
            ])
            ->recordClasses(fn (MenuItem $record) => $record->parent_id ? 'admin-menu-child' : null)
            // Strom: hlavná položka a pod ňou jej podpoložky.
            ->defaultSort(fn ($query) => $query
                ->orderByRaw('COALESCE((SELECT p.position FROM '.$query->getModel()->getTable().' p WHERE p.id = '.$query->getModel()->getTable().'.parent_id), position)')
                ->orderByRaw('COALESCE(parent_id, id)')
                ->orderByRaw('CASE WHEN parent_id IS NULL THEN 0 ELSE 1 END')
                ->orderBy('position'))
            ->reorderable('position')
            ->recordActions([
                CreateAction::make('addChild')->model(MenuItem::class)->label($t('add_child'))->icon(Heroicon::Plus)->link()->color('primary')
                    ->extraAttributes(['class' => 'admin-link-labeled admin-mobile-hidden'])
                    ->visible(fn (MenuItem $record) => $record->parent_id === null)
                    ->fillForm(fn (MenuItem $record) => ['location' => $record->location, 'parent_id' => $record->id, 'type' => 'url'])
                    ->mutateDataUsing(fn (array $data) => [...$data, 'position' => (int) MenuItem::query()->where('location', $data['location'] ?? '')->max('position') + 1]),
                ActionGroup::make([
                    EditAction::make()->mutateRecordDataUsing(fn (array $data, MenuItem $record) => FillsContentTranslations::contentTranslationsForForm($record, $data)),
                    DeleteAction::make(),
                ])->icon(Heroicon::EllipsisHorizontal)->color('gray'),
            ])
            ->emptyStateDescription($t('empty_help'))
            ->paginated(false);
    }

    /** Názov položky pre administráciu (vlastný alebo názov cieľa). */
    public static function title(MenuItem $item): string
    {
        if (filled($item->label)) {
            return (string) $item->label;
        }

        $type = app(MenuLinkTypes::class)->find($item->type);

        return ($type ? (($type->options)()[(string) $item->target] ?? null) : null) ?? (string) $item->target;
    }

    public static function getPages(): array
    {
        return ['index' => ManageMenuItems::route('/')];
    }

    /** V menu pod položkou „Themes“ (zobrazí sa po jej otvorení), aby bolo hlavné menu krátke. */
    public static function getNavigationParentItem(): ?string
    {
        return Themes::getNavigationLabel();
    }
}
