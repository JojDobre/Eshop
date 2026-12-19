<?php

namespace Modules\Marketing\Filament\Pages;

use App\Core\Content\ShopLocales;
use App\Filament\Forms\FeatureNotice;
use App\Filament\Pages\Settings\BaseSettingsPage;
use App\Filament\Pages\Settings\ManageFeatures;
use App\Filament\Settings\SettingsSection;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Modules\Marketing\Http\Controllers\FeedController;
use Modules\Marketing\MarketingSettings;
use Modules\Marketing\Tracking\TrackingCodes;
use Modules\Orders\Models\Coupon;

class ManageMarketingSettings extends BaseSettingsPage
{
    protected static string $settings = MarketingSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static ?int $navigationSort = 63;

    protected static ?string $slug = 'settings/marketing';

    public static function getNavigationLabel(): string
    {
        return __('marketing::admin.nav');
    }

    public function getTitle(): string
    {
        return __('marketing::admin.nav');
    }

    protected function afterSave(): void
    {
        // Feedy sa vygenerujú znova s novými nastaveniami.
        FeedController::flush();
    }

    public function form(Schema $schema): Schema
    {
        $t = fn (string $key, array $replace = []) => __('marketing::admin.'.$key, $replace);
        $id = fn (string $key) => 'regex:'.TrackingCodes::ID_PATTERNS[$key];

        return $schema->components([
            Section::make($t('newsletter.section'))->columns(2)->schema([
                FeatureNotice::make('marketing.newsletter', 'newsletter_enabled'),
                Toggle::make('newsletter_checkout')->label($t('newsletter.checkout'))->visible(fn ($get) => (bool) $get('newsletter_enabled'))->columnSpanFull(),
                ToggleButtons::make('newsletter_provider')->label($t('newsletter.provider'))->inline()->grouped()->live()
                    ->options(['none' => $t('newsletter.provider_none'), 'mailchimp' => 'Mailchimp', 'ecomail' => 'Ecomail'])
                    ->visible(fn ($get) => (bool) $get('newsletter_enabled'))->columnSpanFull(),
                TextInput::make('mailchimp_api_key')->label($t('newsletter.api_key'))->password()->revealable()->maxLength(100)
                    ->visible(fn ($get) => $get('newsletter_enabled') && $get('newsletter_provider') === 'mailchimp'),
                TextInput::make('mailchimp_list_id')->label($t('newsletter.mailchimp_list'))->maxLength(40)
                    ->visible(fn ($get) => $get('newsletter_enabled') && $get('newsletter_provider') === 'mailchimp'),
                TextInput::make('ecomail_api_key')->label($t('newsletter.api_key'))->password()->revealable()->maxLength(100)
                    ->visible(fn ($get) => $get('newsletter_enabled') && $get('newsletter_provider') === 'ecomail'),
                TextInput::make('ecomail_list_id')->label($t('newsletter.ecomail_list'))->maxLength(20)
                    ->visible(fn ($get) => $get('newsletter_enabled') && $get('newsletter_provider') === 'ecomail'),
            ]),
            Section::make($t('abandoned.section'))->description($t('abandoned.help'))->columns(2)->schema([
                FeatureNotice::make('marketing.abandoned', 'abandoned_enabled'),
                TextInput::make('abandoned_delay_hours')->label($t('abandoned.delay'))->required()->integer()->minValue(1)->maxValue(72)->suffix($t('abandoned.hours'))
                    ->visible(fn ($get) => (bool) $get('abandoned_enabled')),
            ]),
            Section::make($t('feeds.section'))->columns(2)->schema([
                FeatureNotice::make('marketing.feeds', 'feeds_enabled'),
                Toggle::make('feeds_out_of_stock')->label($t('feeds.out_of_stock'))->visible(fn ($get) => (bool) $get('feeds_enabled'))->columnSpanFull(),
                Text::make(fn () => $t('feeds.urls', ['heureka' => route('marketing.feed', 'heureka'), 'google' => route('marketing.feed', 'google'), 'facebook' => route('marketing.feed', 'facebook')]))
                    ->columnSpanFull()->visible(fn ($get) => (bool) $get('feeds_enabled')),
            ]),
            Section::make($t('welcome.section'))->description($t('welcome.help'))->columns(2)->schema([
                Toggle::make('welcome_enabled')->label($t('welcome.enabled'))->live()->columnSpanFull(),
                Select::make('welcome_coupon')->label($t('welcome.coupon'))->helperText($t('welcome.coupon_help'))
                    ->options(fn () => Coupon::query()->where('is_active', true)->orderBy('code')->pluck('code', 'code')->all())
                    ->searchable()->native(false)
                    ->required(fn ($get) => (bool) $get('welcome_enabled'))
                    ->visible(fn ($get) => (bool) $get('welcome_enabled') && class_exists(Coupon::class)),
                TextInput::make('welcome_delay')->label($t('welcome.delay'))->suffix($t('welcome.seconds'))->integer()->minValue(0)->maxValue(120)->required()
                    ->visible(fn ($get) => (bool) $get('welcome_enabled')),
                ...collect(app(ShopLocales::class)->enabled())->map(fn (string $locale) => Fieldset::make($t('welcome.texts_for', ['language' => app(ShopLocales::class)->label($locale)]))
                    ->columnSpanFull()
                    ->visible(fn ($get) => (bool) $get('welcome_enabled'))
                    ->schema([
                        TextInput::make("welcome_texts.{$locale}.title")->label($t('welcome.title'))->maxLength(120)
                            ->placeholder(__('marketing::shop.welcome.title', [], $locale))->columnSpanFull(),
                        Textarea::make("welcome_texts.{$locale}.text")->label($t('welcome.text'))->maxLength(400)->rows(2)
                            ->placeholder(__('marketing::shop.welcome.text', [], $locale))->columnSpanFull(),
                    ]))->values()->all(),
            ]),
            Section::make($t('tracking.section'))->description($t('tracking.help'))->columns(2)->schema([
                TextInput::make('ga4_id')->label($t('tracking.ga4'))->placeholder('G-XXXXXXXXXX')->rule($id('ga4_id'))->maxLength(30),
                TextInput::make('meta_pixel_id')->label($t('tracking.pixel'))->placeholder('123456789012345')->rule($id('meta_pixel_id'))->maxLength(30),
                TextInput::make('google_ads_id')->label($t('tracking.ads'))->placeholder('AW-123456789')->rule($id('google_ads_id'))->maxLength(30),
                TextInput::make('google_ads_label')->label($t('tracking.ads_label'))->rule($id('google_ads_label'))->maxLength(40),
            ]),
        ]);
    }

    /** V menu pod položkou „ManageFeatures“ (zobrazí sa po jej otvorení). */
    public static function getNavigationParentItem(): ?string
    {
        return ManageFeatures::getNavigationLabel();
    }

    public static function settingsSection(): SettingsSection
    {
        return SettingsSection::Customers;
    }

    protected static function settingsLangKey(): string
    {
        return 'marketing::admin.settings_tiles.marketing';
    }
}
