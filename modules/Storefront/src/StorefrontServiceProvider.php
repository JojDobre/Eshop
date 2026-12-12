<?php

namespace Modules\Storefront;

use App\Core\Content\AlternateUrls;
use App\Core\Content\LocalizedUrls;
use App\Core\Content\ShopLocales;
use App\Core\Features\FeatureToggle;
use App\Core\Features\FeatureToggles;
use App\Core\Markets\Markets;
use App\Core\Modules\ModuleServiceProvider;
use App\Core\Support\Currencies;
use App\Settings\BrandingSettings;
use App\Settings\CompanySettings;
use App\Settings\GeneralSettings;
use App\Settings\TaxSettings;
use Illuminate\Support\Facades\View;
use Modules\Storefront\Cookies\CookieConsent;
use Modules\Storefront\Cookies\CookieSettings;
use Modules\Storefront\Http\Middleware\CountVisit;
use Modules\Storefront\Http\Middleware\SetStorefrontLocale;
use Modules\Storefront\Pages\LegalPages;
use Modules\Storefront\Sitemap\SitemapRegistry;

class StorefrontServiceProvider extends ModuleServiceProvider
{
    protected function moduleName(): string
    {
        return 'storefront';
    }

    public function register(): void
    {
        $this->app->singleton(SitemapRegistry::class);
        $this->app->singleton(LegalPages::class);
        $this->app->scoped(CookieConsent::class);
        $this->app->singleton(Visits\VisitCounter::class);
    }

    public function boot(): void
    {
        parent::boot();

        // Prepínač lišty cookies v Nastavenia → Funkcie obchodu.
        $toggles = $this->app->make(FeatureToggles::class);
        $toggles->group('storefront', fn () => __('admin.features.groups.storefront'));
        $toggles->register(new FeatureToggle(
            key: 'storefront.cookies',
            group: 'storefront',
            label: fn () => __('storefront::admin.cookies.enabled'),
            description: fn () => __('storefront::admin.cookies.enabled_help'),
            isEnabled: fn () => app(CookieSettings::class)->enabled,
            set: function (bool $enabled): void {
                $settings = app(CookieSettings::class);
                $settings->enabled = $enabled;
                $settings->save();
            },
            settingsUrl: fn () => url('/admin/settings/cookies'),
        ));

        // Počítadlo návštev obchodu (súčet za deň, bez osobných údajov).
        $this->app['router']->pushMiddlewareToGroup('web', CountVisit::class);

        // Trasy s jazykom obchodu dostanú v odkazoch predponu jazyka (/en/…).
        $this->app->make(LocalizedUrls::class)->markRoutesWith(SetStorefrontLocale::class);

        // Údaje o obchode dostupné vo všetkých šablónach vzhľadu.
        View::composer('theme::layouts.app', function (\Illuminate\View\View $view): void {
            // Adresy stránky v ostatných jazykoch (hreflang a prepínač jazyka).
            $view->with('alternateUrls', $this->app->make(AlternateUrls::class)->all());
            // Adresy stránky na ostatných trhoch (prepínač trhu a hreflang pri zapnutých trhoch).
            $view->with('marketLinks', $this->app->make(AlternateUrls::class)->markets());

            $view->with('cookieConsent', $this->app->make(CookieConsent::class));
        });

        View::composer('theme::*', function (\Illuminate\View\View $view): void {
            $view->with('shopLocales', $this->app->make(ShopLocales::class));
            $view->with('shopCurrencies', $this->app->make(Currencies::class));
            $view->with('shopMarkets', $this->app->make(Markets::class));

            $view->with([
                'shop' => app(GeneralSettings::class),
                'branding' => app(BrandingSettings::class),
                'company' => app(CompanySettings::class),
                'legalPages' => app(LegalPages::class),
                'vatPayer' => $this->vatPayer(),
            ]);
        });
    }

    private function vatPayer(): bool
    {
        try {
            return app(TaxSettings::class)->vat_payer;
        } catch (\Throwable) {
            return true;
        }
    }
}
