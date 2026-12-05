<?php

namespace Modules\Pages;

use App\Core\Content\TranslatableModels;
use App\Core\Events\EshopInstalled;
use App\Core\Menus\MenuLinkType;
use App\Core\Menus\MenuLinkTypes;
use App\Core\Modules\ModuleServiceProvider;
use App\Core\Setup\SetupChecklist;
use App\Core\Setup\SetupStep;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Modules\Pages\Filament\Resources\Pages\PageResource;
use Modules\Pages\Listeners\CreateDefaultPages;
use Modules\Pages\Models\Page;
use Modules\Storefront\Pages\LegalDocument;
use Modules\Storefront\Pages\LegalPages;
use Modules\Storefront\Sitemap\SitemapRegistry;
use Modules\Storefront\Sitemap\SitemapUrl;

class PagesServiceProvider extends ModuleServiceProvider
{
    protected function moduleName(): string
    {
        return 'pages';
    }

    public function boot(): void
    {
        parent::boot();

        // Stránky ako cieľ položky ponuky (menu).
        $this->app->make(MenuLinkTypes::class)->register(new MenuLinkType(
            key: 'page',
            label: fn () => __('pages::admin.label'),
            options: fn () => Page::query()->orderBy('position')->get()->mapWithKeys(fn (Page $page) => [(string) $page->id => $page->name])->all(),
            resolve: function (string $target): ?array {
                $page = Page::query()->visible()->find((int) $target);

                return $page ? ['url' => $page->url(), 'label' => $page->name] : null;
            },
        ));

        // Preložiteľný obsah (hromadný preklad).
        $this->app->make(TranslatableModels::class)->register(Page::class, fn () => __('pages::admin.plural'));

        Event::listen(EshopInstalled::class, CreateDefaultPages::class);

        $legal = $this->app->make(LegalPages::class);
        $legal->register(LegalPages::TERMS, fn () => $this->urlForRole(Page::ROLE_TERMS));
        $legal->register(LegalPages::PRIVACY, fn () => $this->urlForRole(Page::ROLE_PRIVACY));
        $legal->register(LegalPages::CONTACT, fn () => $this->urlForRole(Page::ROLE_CONTACT));
        $legal->registerDocument(LegalPages::TERMS, fn () => $this->documentForRole(LegalPages::TERMS, Page::ROLE_TERMS));
        $legal->registerDocument(LegalPages::PRIVACY, fn () => $this->documentForRole(LegalPages::PRIVACY, Page::ROLE_PRIVACY));

        View::composer('theme::partials.footer', function (\Illuminate\View\View $view): void {
            $view->with('footerPages', Page::query()->visible()->where('show_in_footer', true)->get());
        });

        $this->app->make(SitemapRegistry::class)->add(function (): iterable {
            foreach (Page::query()->visible()->get() as $page) {
                yield new SitemapUrl($page->url(), $page->updated_at);
            }
        });

        // Krok kontrolného zoznamu „Spustenie obchodu“ na nástenke.
        $this->app->make(SetupChecklist::class)->register(new SetupStep(
            key: 'terms',
            label: fn () => __('pages::admin.setup_step.label'),
            help: fn () => __('pages::admin.setup_step.help'),
            isDone: fn (): bool => self::termsAreFilledIn(),
            url: fn (): ?string => self::termsUrl(),
            sort: 50,
        ));
    }

    /** Obchodné podmienky existujú, sú zverejnené a neobsahujú zástupné texty zo vzoru („[Doplňte.]“). */
    private static function termsAreFilledIn(): bool
    {
        $page = Page::query()->where('role', Page::ROLE_TERMS)->where('is_visible', true)->first();

        if ($page === null) {
            return false;
        }

        foreach ($page->getTranslations('content') as $content) {
            if (preg_match('/\[(Dopl|Fill|Describe|obchodn|company)/iu', (string) $content)) {
                return false;
            }
        }

        return true;
    }

    private static function termsUrl(): ?string
    {
        if (! PageResource::canAccess()) {
            return null;
        }

        $page = Page::query()->where('role', Page::ROLE_TERMS)->first();

        return $page === null ? PageResource::getUrl() : PageResource::getUrl('edit', ['record' => $page]);
    }

    private function urlForRole(string $role): ?string
    {
        return Page::query()->where('role', $role)->where('is_visible', true)->first()?->url();
    }

    private function documentForRole(string $key, string $role): ?LegalDocument
    {
        $page = Page::query()->where('role', $role)->where('is_visible', true)->first();

        if ($page === null) {
            return null;
        }

        $version = $page->currentVersion();
        $version->setRelation('page', $page);

        return new LegalDocument($key, $version->version, $version->name, (string) $version->content, $version->url(), $version->created_at);
    }
}
