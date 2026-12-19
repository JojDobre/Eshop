<?php

namespace App\Filament\Pages;

use App\Core\Content\ShopLocales;
use App\Core\Themes\Theme;
use App\Core\Themes\ThemeManager;
use App\Core\Themes\ThemeOptions;
use App\Filament\Forms\BlockBuilder;
use App\Filament\Forms\RichText;
use App\Http\Middleware\ApplyThemePreview;
use App\Models\BlockLayout;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Modules\Catalog\Models\Category;
use Modules\Catalog\Models\Product;

/**
 * Prispôsobenie šablóny: vľavo nastavenia, vpravo stránka, ktorá sa mení hneď pri úprave.
 * Neuložené hodnoty sú iba v relácii administrátora, zákazníci ich nevidia.
 */
class CustomizeTheme extends Page implements HasSchemas
{
    use InteractsWithSchemas;

    protected static ?string $slug = 'themes/{theme}/customize';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.customize-theme';

    /** Editor na celú šírku: vľavo nastavenia, vpravo náhľad. */
    protected Width|string|null $maxContentWidth = Width::Full;

    public string $theme = '';

    /** Pole s blokmi úvodnej stránky (ukladajú sa do Obsah → Úvodná stránka a bloky, nie do nastavení šablóny). */
    public const BLOCKS_FIELD = 'home_blocks_editor';

    /** Stránka v náhľade. */
    public string $previewPath = '/';

    /** @var array<string, mixed> */
    public ?array $data = [];

    /** Jazyk, v ktorom sa upravujú texty šablóny (predvolený jazyk = hlavné hodnoty, ostatné = preklady). */
    public string $textLocale = '';

    /** @var array<string, array<string, mixed>> Texty v jazykoch, ktoré sa práve neupravujú: {jazyk: {kľúč: text}}. */
    public array $texts = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->can('settings.manage') ?? false;
    }

    public function mount(string $theme): void
    {
        abort_if(app(ThemeManager::class)->find($theme) === null, 404);

        $this->theme = $theme;
        $this->textLocale = app(ShopLocales::class)->default();
        $values = app(ThemeOptions::class)->values($this->themeModel(), $this->textLocale);
        $this->texts = app(ThemeOptions::class)->translations($this->themeModel());
        session()->put(ApplyThemePreview::SESSION_VALUES.'.'.$theme, [...$values, ThemeOptions::TRANSLATIONS => $this->texts]);
        $this->form->fill([...$values, self::BLOCKS_FIELD => $this->homeBlocks()]);
    }

    /**
     * Jazyky obchodu na prepínanie textov (iba pri viacjazyčnom obchode).
     *
     * @return array<string, string>
     */
    public function textLocales(): array
    {
        $locales = app(ShopLocales::class);

        return $locales->isMultilingual() ? collect($locales->enabled())->mapWithKeys(fn ($locale) => [$locale => $locales->label($locale)])->all() : [];
    }

    /** Prepne jazyk upravovaných textov; rozpísané texty v pôvodnom jazyku sa zapamätajú. */
    public function switchTextLocale(string $locale): void
    {
        if (! array_key_exists($locale, $this->textLocales()) || $locale === $this->textLocale) {
            return;
        }

        $state = $this->form->getRawState();
        $keys = $this->translatableKeys();

        foreach ($keys as $key) {
            $this->texts[$this->textLocale][$key] = $state[$key] ?? '';
        }

        $this->textLocale = $locale;

        foreach ($keys as $key) {
            $state[$key] = $this->texts[$locale][$key] ?? '';
        }

        $this->form->fill($state);
        $this->refreshPreview();
    }

    /** @return list<string> */
    private function translatableKeys(): array
    {
        return array_keys(array_filter(app(ThemeManager::class)->settingDefinitions($this->themeModel()),
            fn (array $definition) => in_array($definition['type'], ThemeOptions::TRANSLATABLE_TYPES, true)));
    }

    /**
     * Hodnoty formulára s textmi v predvolenom jazyku v hlavných kľúčoch a prekladmi pod kľúčom _translations.
     *
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    private function withTranslations(array $state): array
    {
        $default = app(ShopLocales::class)->default();
        $texts = $this->texts;

        foreach ($this->translatableKeys() as $key) {
            $texts[$this->textLocale][$key] = $state[$key] ?? '';
        }

        foreach ($this->translatableKeys() as $key) {
            $state[$key] = $texts[$default][$key] ?? $state[$key] ?? '';
        }

        unset($texts[$default]);
        $state[ThemeOptions::TRANSLATIONS] = $texts;

        return $state;
    }

    /**
     * Bloky úvodnej stránky v predvolenom jazyku obchodu.
     *
     * @return array<int|string, mixed>
     */
    private function homeBlocks(): array
    {
        $blocks = BlockLayout::query()->where('key', BlockLayout::HOME)->first()
            ?->getTranslation('blocks', app(ShopLocales::class)->default(), true);

        return is_array($blocks) ? $blocks : [];
    }

    /** Názov v drobčekoch hornej lišty (stránka nie je v menu). */
    public static function getNavigationLabel(): string
    {
        $theme = app(ThemeManager::class)->find((string) request()->route('theme'));

        return $theme ? __('admin.themes.customize_title', ['theme' => $theme->title()]) : __('admin.themes.customize');
    }

    public function getTitle(): string
    {
        return __('admin.themes.customize_title', ['theme' => $this->themeModel()->title()]);
    }

    /** Segmentový prepínač sa hodí iba pre najviac tri krátke voľby, dlhšie by sa v paneli nezmestili. */
    private function fitsSegmented(array $options): bool
    {
        if (count($options) > 3) {
            return false;
        }

        foreach ($options as $value => $labels) {
            if (mb_strlen(Theme::label($labels, (string) $value)) > 12) {
                return false;
            }
        }

        return true;
    }

    public function themeModel(): Theme
    {
        return app(ThemeManager::class)->find($this->theme) ?? abort(404);
    }

    /** Poradie skupín nastavení: najprv rozloženie a hlavička, potom obsah úvodnej stránky a štýl. */
    private const GROUP_ORDER = ['layout', 'blocks', 'style', 'header', 'home', 'catalog', 'routine', 'quiz', 'look', 'story', 'instagram', 'occasions', 'subscription', 'steps', 'digital', 'picks', 'animals', 'event', 'farm', 'about', 'offer', 'reviews', 'faq', 'contact', 'blog', 'colors', 'footer', 'general'];

    /** Ikony skupín v zozname sekcií (ostatné majú všeobecnú ikonu). */
    private const GROUP_ICONS = [
        'layout' => 'heroicon-o-squares-2x2', 'blocks' => 'heroicon-o-square-3-stack-3d', 'style' => 'heroicon-o-swatch',
        'colors' => 'heroicon-o-swatch', 'header' => 'heroicon-o-bars-3', 'footer' => 'heroicon-o-bars-3-bottom-left',
        'home' => 'heroicon-o-home', 'catalog' => 'heroicon-o-shopping-bag', 'blog' => 'heroicon-o-newspaper',
        'faq' => 'heroicon-o-question-mark-circle', 'contact' => 'heroicon-o-map-pin', 'reviews' => 'heroicon-o-star',
        'about' => 'heroicon-o-information-circle', 'instagram' => 'heroicon-o-camera', 'general' => 'heroicon-o-cog-6-tooth',
    ];

    /**
     * Definície nastavení zoskupené a zoradené podľa skupín.
     *
     * @return array<string, array<string, array<string, mixed>>>
     */
    private function groupedDefinitions(): array
    {
        $groups = [];

        foreach (app(ThemeManager::class)->settingDefinitions($this->themeModel()) as $key => $definition) {
            // Nastavenia blogu iba pri zapnutom module Blog.
            if (($definition['group'] ?? null) === 'blog' && ! Route::has('blog.index')) {
                continue;
            }

            $groups[$definition['group'] ?? 'general'][$key] = $definition;
        }

        $order = array_flip(self::GROUP_ORDER);
        uksort($groups, fn ($a, $b) => ($order[$a] ?? 99) <=> ($order[$b] ?? 99));

        return $groups;
    }

    /**
     * Zoznam sekcií v ľavom paneli: kľúč => popis, ikona a počet nastavení. Bloky úvodnej stránky hneď za rozložením.
     *
     * @return array<string, array{label: string, icon: string, count: int|null}>
     */
    public function groups(): array
    {
        $list = [];

        foreach ($this->groupedDefinitions() as $group => $definitions) {
            $list[$group] = ['label' => $this->groupLabel($group), 'icon' => self::GROUP_ICONS[$group] ?? 'heroicon-o-adjustments-horizontal', 'count' => count($definitions)];
        }

        $blocks = ['blocks' => ['label' => __('admin.themes.blocks_section'), 'icon' => self::GROUP_ICONS['blocks'], 'count' => null]];
        $position = min(1, count($list));

        return array_slice($list, 0, $position, true) + $blocks + array_slice($list, $position, null, true);
    }

    private function groupLabel(string $group): string
    {
        $label = __('admin.themes.groups.'.$group);

        return $label === 'admin.themes.groups.'.$group ? Str::ucfirst($group) : $label;
    }

    public function form(Schema $schema): Schema
    {
        $sections = [];

        // Každá skupina je samostatný panel; v ľavom stĺpci je vždy viditeľný iba ten, ktorý je otvorený (Alpine `group`).
        foreach ($this->groupedDefinitions() as $group => $definitions) {
            $sections[$group] = Section::make()
                ->schema(collect($definitions)->map(fn (array $definition, string $key) => $this->field($key, $definition))->values()->all())
                ->extraAttributes(['x-show' => "group === '{$group}'", 'x-cloak' => true]);
        }

        // Bloky úvodnej stránky: vlastné sekcie (produkty z kategórie, text, video, formulár…).
        $blocks = Section::make()
            ->description(__('admin.themes.blocks_section_help'))
            ->schema([BlockBuilder::make(self::BLOCKS_FIELD)->live()->afterStateUpdated(fn () => $this->refreshPreview())])
            ->extraAttributes(['x-show' => "group === 'blocks'", 'x-cloak' => true]);

        $position = min(1, count($sections));
        $sections = [...array_slice($sections, 0, $position), $blocks, ...array_slice($sections, $position)];

        return $schema->statePath('data')->components(array_values($sections));
    }

    /**
     * Pole formulára podľa typu nastavenia v theme.json.
     *
     * @param  array<string, mixed>  $definition
     */
    private function field(string $key, array $definition): mixed
    {
        $label = Theme::label($definition['label'], $key);
        $help = $definition['help'] !== [] ? Theme::label($definition['help']) : null;

        $field = match ($definition['type']) {
            'color' => ColorPicker::make($key)->live(debounce: 400),
            // Do troch krátkych možností segmentový prepínač (napr. Tvar tlačidiel), inak rozbaľovací zoznam.
            'select' => $this->fitsSegmented($definition['options'])
                ? ToggleButtons::make($key)->options(collect($definition['options'])->map(fn ($labels, $value) => Theme::label($labels, (string) $value))->all())
                    ->inline()->grouped()->live()->extraFieldWrapperAttributes(['class' => 'admin-segmented-toggle admin-segmented-full'])
                : Select::make($key)->options(collect($definition['options'])->map(fn ($labels, $value) => Theme::label($labels, (string) $value))->all())->selectablePlaceholder(false)->native(false)->live(),
            'toggle' => Toggle::make($key)->live(),
            'number' => TextInput::make($key)->numeric()->live(debounce: 600),
            'textarea' => Textarea::make($key)->rows(3)->maxLength(5000)->live(debounce: 600)->placeholder(fn () => $this->defaultText($key)),
            'richtext' => RichText::make($key, 'theme')->live(debounce: 1000),
            'sections' => Repeater::make($key)
                // Kompaktná tabuľka: jedna sekcia = jeden riadok (sekcia, rozloženie, poradie šípkami).
                ->table(array_values(array_filter([
                    TableColumn::make(__('admin.themes.section')),
                    $definition['layouts'] !== [] ? TableColumn::make(__('admin.themes.layout'))->width('8.5rem') : null,
                ])))
                ->schema(array_values(array_filter([
                    Select::make('section')->hiddenLabel()->required()->selectablePlaceholder(false)
                        ->options(collect($definition['options'])->map(fn ($labels, $value) => Theme::label($labels, (string) $value))->all()),
                    $definition['layouts'] !== [] ? Select::make('layout')->hiddenLabel()->selectablePlaceholder(false)
                        ->options(collect($definition['layouts'])->map(fn ($labels, $value) => Theme::label($labels, (string) $value))->all())
                        ->default(array_key_first($definition['layouts'])) : null,
                ])))
                ->reorderable()->reorderableWithButtons()->defaultItems(0)
                ->addActionLabel(__('admin.themes.add_section'))
                ->live(),
            'image' => FileUpload::make($key)->disk('public')->directory('theme')->visibility('public')->image()->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])->maxSize(4096)->live(),
            default => TextInput::make($key)->maxLength(500)->live(debounce: 600)->placeholder(fn () => $this->defaultText($key)),
        };

        return $field->label($label)->helperText($help)->afterStateUpdated(fn () => $this->refreshPreview());
    }

    /** Pri preklade sa v prázdnom poli zobrazí text v predvolenom jazyku. */
    private function defaultText(string $key): ?string
    {
        if ($this->textLocale === '' || $this->textLocale === app(ShopLocales::class)->default()) {
            return null;
        }

        $text = $this->texts[app(ShopLocales::class)->default()][$key] ?? app(ThemeOptions::class)->values($this->themeModel(), app(ShopLocales::class)->default())[$key] ?? null;

        return is_scalar($text) && trim((string) $text) !== '' ? Str::limit((string) $text, 120) : null;
    }

    /** Neuložené hodnoty do relácie a obnovenie náhľadu. */
    public function refreshPreview(): void
    {
        session()->put(ApplyThemePreview::SESSION_VALUES.'.'.$this->theme, $this->withTranslations($this->form->getRawState()));
        $this->dispatch('theme-preview-refresh');
    }

    /**
     * @param  list<array<string, mixed>>  $blocks
     */
    private function saveHomeBlocks(array $blocks): void
    {
        $locale = app(ShopLocales::class)->default();
        $layout = BlockLayout::query()->firstOrNew(['key' => BlockLayout::HOME]);
        // Zmazané všetky bloky sa uložia ako prázdny zoznam (inak by sa zobrazili bloky iného jazyka).
        $blocks === [] && $layout->getTranslatedLocales('blocks') === []
            ? $layout->forgetTranslation('blocks', $locale)
            : $layout->setTranslation('blocks', $locale, $blocks);
        $layout->save();
    }

    public function previewUrl(): string
    {
        $active = app(ThemeManager::class)->activeName() === $this->theme;
        $path = str_starts_with($this->previewPath, '/') ? $this->previewPath : '/';

        // Náhľad prekladu: stránka v upravovanom jazyku.
        if ($this->textLocale !== '' && $this->textLocale !== app(ShopLocales::class)->default()) {
            $path = '/'.app(ShopLocales::class)->urlCode($this->textLocale).($path === '/' ? '' : $path);
        }

        return url($path).'?theme_customize=1&theme_preview='.($active ? '0' : $this->theme);
    }

    /**
     * Stránky na výber v náhľade.
     *
     * @return array<string, string>
     */
    public function previewPages(): array
    {
        $pages = ['/' => __('admin.themes.preview_pages.home')];

        if (class_exists(Category::class)) {
            $category = Category::query()->where('is_visible', true)->first();
            $product = Product::query()->where('is_visible', true)->first();
            $category && $pages[parse_url($category->url(), PHP_URL_PATH) ?: '/'] = __('admin.themes.preview_pages.category');
            $product && $pages[parse_url($product->url(), PHP_URL_PATH) ?: '/'] = __('admin.themes.preview_pages.product');
        }

        if (Route::has('cart.show')) {
            $pages[parse_url(route('cart.show'), PHP_URL_PATH) ?: '/'] = __('admin.themes.preview_pages.cart');
        }

        // Pri obchode v podpriečinku sa cesta počíta od koreňa obchodu.
        $base = rtrim((string) parse_url(url('/'), PHP_URL_PATH), '/');

        return collect($pages)->mapWithKeys(fn ($label, $path) => [$base !== '' && str_starts_with($path, $base) ? (substr($path, strlen($base)) ?: '/') : $path => $label])->all();
    }

    public function save(): void
    {
        $state = $this->form->getState();
        $this->saveHomeBlocks(array_values((array) ($state[self::BLOCKS_FIELD] ?? [])));
        unset($state[self::BLOCKS_FIELD]);

        app(ThemeOptions::class)->save($this->themeModel(), $this->withTranslations($state));
        session()->put(ApplyThemePreview::SESSION_VALUES.'.'.$this->theme, $this->withTranslations($this->form->getRawState()));

        Notification::make()->success()->title(__('admin.themes.saved'))->send();
        $this->dispatch('theme-saved');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('reset')->label(__('admin.themes.reset'))->icon('heroicon-m-arrow-uturn-left')->color('gray')->link()->requiresConfirmation()
                ->modalDescription(__('admin.themes.reset_confirm'))
                ->action(function (): void {
                    app(ThemeOptions::class)->reset($this->themeModel());
                    $this->texts = [];
                    $this->textLocale = app(ShopLocales::class)->default();
                    $values = app(ThemeOptions::class)->values($this->themeModel(), $this->textLocale);
                    $this->form->fill([...$values, self::BLOCKS_FIELD => $this->homeBlocks()]);
                    $this->refreshPreview();
                }),
            Action::make('save')->label(__('admin.themes.save'))->icon('heroicon-m-check')->keyBindings(['mod+s'])->action(fn () => $this->save()),
        ];
    }
}
