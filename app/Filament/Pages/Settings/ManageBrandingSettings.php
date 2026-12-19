<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Forms\ColorSwatches;
use App\Filament\Settings\SettingsSection;
use App\Filament\Settings\SettingsStatus;
use App\Settings\BrandingSettings;
use App\Settings\GeneralSettings;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ManageBrandingSettings extends BaseSettingsPage
{
    protected static string $settings = BrandingSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPaintBrush;

    protected static ?int $navigationSort = 20;

    protected static ?string $slug = 'settings/branding';

    /** Povolené formáty obrázkov. SVG zámerne chýba, kým nebude dostupné jeho bezpečné čistenie. */
    private const IMAGE_TYPES = ['image/png', 'image/jpeg', 'image/webp'];

    public static function getNavigationLabel(): string
    {
        return __('admin.settings.branding.title');
    }

    public function getTitle(): string
    {
        return __('admin.settings.branding.title');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('admin.settings.branding.section_logo'))
                ->columns(1)
                ->columnSpanFull()
                ->schema([
                    $this->image('logo')
                        ->label(__('admin.settings.branding.logo'))
                        ->helperText(__('admin.settings.branding.logo_help')),
                    $this->image('logo_dark')
                        ->label(__('admin.settings.branding.logo_dark'))
                        ->helperText(__('admin.settings.branding.logo_dark_help')),
                    $this->image('favicon', ['image/png', 'image/x-icon', 'image/vnd.microsoft.icon'])
                        ->label(__('admin.settings.branding.favicon'))
                        ->helperText(__('admin.settings.branding.favicon_help'))
                        ->maxSize(512),
                ]),
            Section::make(__('admin.settings.branding.section_colors'))
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
                    // Vzorky farieb ako v návrhu, vlastná farba cez „+“; vedľa náhľad tlačidla a odkazu.
                    ColorSwatches::make('primary_color')
                        ->label(__('admin.settings.branding.primary_color'))
                        ->helperText(__('admin.settings.branding.primary_color_help'))
                        ->swatches(['#44702F', '#4F46E5', '#0F766E', '#B45309', '#BE185D', '#111827'])
                        ->allowsCustom()
                        ->regex('/^#[0-9a-fA-F]{6}$/')
                        ->required(),
                    View::make('filament.pages.partials.brand-preview')
                        ->viewData(['initial' => mb_strtoupper(mb_substr((string) app(GeneralSettings::class)->shop_name, 0, 1))]),
                ]),
        ]);
    }

    /**
     * @param  list<string>|null  $types
     */
    private function image(string $name, ?array $types = null): FileUpload
    {
        return FileUpload::make($name)
            ->disk('public')
            ->directory('branding')
            ->visibility('public')
            ->image()
            ->acceptedFileTypes($types ?? self::IMAGE_TYPES)
            ->maxSize(2048);
    }

    /** V menu pod položkou „ManageGeneralSettings“ (zobrazí sa po jej otvorení). */
    public static function getNavigationParentItem(): ?string
    {
        return ManageGeneralSettings::getNavigationLabel();
    }

    public static function settingsSection(): SettingsSection
    {
        return SettingsSection::Shop;
    }

    protected static function settingsLangKey(): string
    {
        return 'admin.settings_hub.tiles.branding';
    }

    public static function settingsStatus(): ?SettingsStatus
    {
        return blank(app(BrandingSettings::class)->logo) ? SettingsStatus::missing(__('admin.settings_hub.status.missing_logo')) : SettingsStatus::ok();
    }
}
