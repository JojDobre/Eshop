<?php

namespace App\Filament\Pages\Settings;

use App\Core\Content\ContentTranslationFiller;
use App\Core\Content\ShopLocales;
use App\Core\Markets\Markets;
use App\Core\Markets\MarketSetup;
use App\Core\Themes\ThemeManager;
use App\Filament\Forms\FeatureNotice;
use App\Filament\Forms\TranslationFields;
use App\Filament\Settings\SettingsSection;
use App\Settings\GeneralSettings;
use BackedEnum;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;

class ManageGeneralSettings extends BaseSettingsPage
{
    protected static string $settings = GeneralSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static ?int $navigationSort = 10;

    protected static ?string $slug = 'settings/general';

    public static function getNavigationLabel(): string
    {
        return __('admin.settings.general.title');
    }

    public function getTitle(): string
    {
        return __('admin.settings.general.title');
    }

    public function getSubheading(): ?string
    {
        return static::settingsDescription();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make(__('admin.settings.general.section_shop'))
                ->columns(2)
                ->schema([
                    TextInput::make('shop_name')
                        ->label(__('admin.settings.general.shop_name'))
                        ->required()
                        ->maxLength(120),
                    TextInput::make('tagline')
                        ->label(__('admin.settings.general.tagline'))
                        ->helperText(__('admin.settings.general.tagline_help'))
                        ->maxLength(200),
                    TextInput::make('contact_email')
                        ->label(__('admin.settings.general.contact_email'))
                        ->email()
                        ->required()
                        ->maxLength(255),
                    TextInput::make('contact_phone')
                        ->label(__('admin.settings.general.contact_phone'))
                        ->tel()
                        ->maxLength(40),
                    TranslationFields::settings([
                        'tagline' => fn (string $name) => TextInput::make($name)->label(__('admin.settings.general.tagline'))->maxLength(200),
                    ]),
                ]),
            Section::make(__('admin.settings.general.section_regional'))
                ->columns(['default' => 1, 'sm' => 2])
                ->schema([
                    Select::make('default_locale')
                        ->label(__('admin.settings.general.default_locale'))
                        ->helperText(__('admin.settings.general.default_locale_help'))
                        ->options(config('eshop.content_locales'))
                        ->required()
                        ->live()
                        ->native(false),
                    Select::make('default_currency')
                        ->label(__('admin.settings.general.default_currency'))
                        ->options(collect(config('eshop.currencies'))->mapWithKeys(fn ($symbol, $code) => [$code => "{$code} ({$symbol})"]))
                        ->required()
                        ->native(false),
                    Select::make('country')
                        ->label(__('admin.settings.general.country'))
                        ->searchable()
                        ->options(collect(config('eshop.countries'))->mapWithKeys(fn ($code) => [$code => __('countries.'.$code)]))
                        ->required()
                        ->native(false),
                    Text::make(__('admin.markets.locales_managed'))
                        ->columnSpanFull()
                        ->visible(fn () => app(Markets::class)->enabled()),
                    FeatureNotice::make('core.locales', 'locales_enabled'),
                    CheckboxList::make('locales')
                        ->label(__('admin.settings.general.locales'))
                        ->helperText(__('admin.settings.general.locales_help'))
                        ->options(fn (Get $get) => collect(config('eshop.content_locales'))->except($get('default_locale'))
                            ->map(fn (string $label, string $code) => new HtmlString('<span>'.e($label).'</span><code>/'.e(app(ShopLocales::class)->urlCode($code)).'/</code>'))->all())
                        ->allowHtml()
                        ->extraAttributes(['class' => 'admin-locale-checks'])
                        ->columns(['default' => 1, 'sm' => 2])
                        ->columnSpanFull()
                        ->visible(fn (Get $get) => (bool) $get('locales_enabled') && ! app(Markets::class)->enabled())
                        ->dehydrateStateUsing(fn (?array $state, Get $get) => array_values(array_diff($state ?? [], [$get('default_locale')]))),
                ]),
        ]);
    }

    /** Predvolený jazyk pred uložením (pri zmene sa obsah doplní do nového jazyka). */
    private ?string $previousLocale = null;

    protected function beforeSave(): void
    {
        $this->previousLocale = app(GeneralSettings::class)->default_locale;
    }

    protected function afterSave(): void
    {
        app(ThemeManager::class)->flush();
        app(ShopLocales::class)->refresh();
        // Hlavný trh má vždy predvolený jazyk a menu obchodu.
        app(MarketSetup::class)->syncDefault();

        $locale = app(GeneralSettings::class)->default_locale;

        // Zmena predvoleného jazyka: obsah napísaný v pôvodnom jazyku sa doplní aj do nového, aby produkty,
        // stránky a ich adresy nezmizli. Preklady potom upravíte v administrácii.
        if ($this->previousLocale !== null && $this->previousLocale !== $locale) {
            app(ContentTranslationFiller::class)->fill($locale, $this->previousLocale);
        }
    }

    public static function settingsSection(): SettingsSection
    {
        return SettingsSection::Shop;
    }

    protected static function settingsLangKey(): string
    {
        return 'admin.settings_hub.tiles.general';
    }
}
