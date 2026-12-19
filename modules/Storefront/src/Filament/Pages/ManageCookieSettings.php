<?php

namespace Modules\Storefront\Filament\Pages;

use App\Filament\Forms\FeatureNotice;
use App\Filament\Pages\Settings\BaseSettingsPage;
use App\Filament\Pages\Settings\ManageGeneralSettings;
use App\Filament\Settings\SettingsSection;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Modules\Storefront\Cookies\CookieSettings;

class ManageCookieSettings extends BaseSettingsPage
{
    protected static string $settings = CookieSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?int $navigationSort = 60;

    protected static ?string $slug = 'settings/cookies';

    public static function getNavigationLabel(): string
    {
        return __('storefront::admin.cookies.title');
    }

    public function getTitle(): string
    {
        return __('storefront::admin.cookies.title');
    }

    public function form(Schema $schema): Schema
    {
        $t = fn (string $key) => __('storefront::admin.cookies.'.$key);

        return $schema->components([
            static::infoNotice($t('intro')),
            Section::make($t('codes'))
                ->description($t('codes_help'))
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
                    FeatureNotice::make('storefront.cookies', 'enabled'),
                    Textarea::make('analytics_code')->label($t('analytics_code'))->helperText($t('analytics_code_help'))
                        ->rows(6)->extraInputAttributes(['class' => 'font-mono text-xs']),
                    Textarea::make('marketing_code')->label($t('marketing_code'))->helperText($t('marketing_code_help'))
                        ->rows(6)->extraInputAttributes(['class' => 'font-mono text-xs']),
                ]),
        ]);
    }

    /** V menu pod položkou „ManageGeneralSettings“ (zobrazí sa po jej otvorení). */
    public static function getNavigationParentItem(): ?string
    {
        return ManageGeneralSettings::getNavigationLabel();
    }

    public static function settingsSection(): SettingsSection
    {
        return SettingsSection::Legal;
    }

    protected static function settingsLangKey(): string
    {
        return 'storefront::admin.settings_tiles.cookies';
    }
}
