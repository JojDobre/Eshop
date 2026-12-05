<?php

namespace Modules\Catalog;

use App\Core\Blocks\BlockTypes;
use App\Core\Content\TranslatableModels;
use App\Core\Events\EshopInstalled;
use App\Core\Features\FeatureToggles;
use App\Core\Mail\EmailTemplateDefinition;
use App\Core\Mail\EmailTemplates;
use App\Core\Menus\MenuLinkType;
use App\Core\Menus\MenuLinkTypes;
use App\Core\Modules\ModuleServiceProvider;
use App\Core\Setup\SetupChecklist;
use App\Core\Setup\SetupStep;
use App\Core\Themes\ThemeOptions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Modules\Catalog\Comparison\Comparison;
use Modules\Catalog\Events\StockLow;
use Modules\Catalog\Filament\Resources\Products\ProductResource;
use Modules\Catalog\Listeners\NotifyAboutLowStock;
use Modules\Catalog\Listeners\SeedDemoCatalog;
use Modules\Catalog\Models\Category;
use Modules\Catalog\Models\Product;
use Modules\Catalog\Models\ProductVariant;
use Modules\Storefront\Sitemap\SitemapRegistry;
use Modules\Storefront\Sitemap\SitemapUrl;

class CatalogServiceProvider extends ModuleServiceProvider
{
    protected function moduleName(): string
    {
        return 'catalog';
    }

    public function boot(): void
    {
        parent::boot();

        CatalogFeatures::register($this->app->make(FeatureToggles::class));

        CatalogBlocks::register($this->app->make(BlockTypes::class));

        // Kategórie a produkty ako cieľ položky ponuky (menu).
        $links = $this->app->make(MenuLinkTypes::class);
        $links->register(new MenuLinkType(
            key: 'category',
            label: fn () => __('catalog::admin.category.label'),
            options: fn () => Category::query()->with('parent.parent')->get()->mapWithKeys(fn (Category $category) => [(string) $category->id => $category->pathName()])->sort()->all(),
            resolve: function (string $target): ?array {
                $category = Category::query()->where('is_visible', true)->find((int) $target);

                return $category ? ['url' => $category->url(), 'label' => $category->name] : null;
            },
        ));
        $links->register(new MenuLinkType(
            key: 'product',
            label: fn () => __('catalog::admin.product.label'),
            options: fn () => Product::query()->orderBy('id')->limit(500)->get()->mapWithKeys(fn (Product $product) => [(string) $product->id => $product->name])->all(),
            resolve: function (string $target): ?array {
                $product = Product::query()->visible()->find((int) $target);

                return $product ? ['url' => $product->url(), 'label' => $product->name] : null;
            },
        ));

        // Preložiteľný obsah (hromadný preklad).
        $this->app->make(TranslatableModels::class)->register(Product::class, fn () => __('catalog::admin.product.plural'));
        $this->app->make(TranslatableModels::class)->register(Category::class, fn () => __('catalog::admin.category.plural'));

        Event::listen(EshopInstalled::class, SeedDemoCatalog::class);
        Event::listen(StockLow::class, NotifyAboutLowStock::class);

        // Strážny pes: po naskladnení (alebo zverejnení) produktu sa pošlú čakajúce upozornenia.
        $notifyStockAlerts = fn (Product $product) => DB::afterCommit(fn () => app(StockAlerts::class)->notifyIfAvailable($product->fresh()));
        Product::updated(function (Product $product) use ($notifyStockAlerts): void {
            if ($product->wasChanged(['stock_quantity', 'is_visible', 'track_stock'])) {
                $notifyStockAlerts($product);
            }
        });
        ProductVariant::updated(function (ProductVariant $variant) use ($notifyStockAlerts): void {
            if ($variant->wasChanged(['stock_quantity', 'is_active']) && $variant->product !== null) {
                $notifyStockAlerts($variant->product);
            }
        });
        $this->app->make(EmailTemplates::class)->register(new EmailTemplateDefinition(
            'catalog.stock_available', 'catalog::mail_templates.stock_available',
            ['product_name', 'product_url', 'unsubscribe_url', 'shop_name'],
            sample: ['product_name' => 'Prepeličie vajcia (30 ks)', 'product_url' => url('/'), 'unsubscribe_url' => url('/'), 'shop_name' => config('app.name')],
        ));

        // Porovnávač: počet a produkty v ňom (hlavička, tlačidlá „Porovnať“).
        View::composer('theme::*', function (\Illuminate\View\View $view): void {
            $enabled = Comparison::enabled();
            $ids = $enabled ? app(Comparison::class)->ids() : [];
            $view->with(['compareEnabled' => $enabled, 'compareIds' => $ids, 'compareCount' => count($ids)]);
        });

        // Kategórie v hlavičke obchodu.

        View::composer(['theme::partials.header', 'theme::partials.footer'], function (\Illuminate\View\View $view): void {
            $view->with('navigationCategories', once(fn () => Category::query()->visible()->roots()->limit(8)->get()));
        });

        // Úvodná stránka: kategórie a produkty podľa nastavenia šablóny (novinky, najpredávanejšie, v akcii).
        // Premenná sa volá latestProducts kvôli šablónam, nadpis zodpovedá zvolenému výberu.
        View::composer('theme::templates.home', function (\Illuminate\View\View $view): void {
            $source = (string) (app(ThemeOptions::class)->get('products_source') ?: 'latest');

            $view->with([
                'homeCategories' => Category::query()->visible()->roots()->limit(6)->get(),
                'latestProducts' => CatalogBlocks::homeProducts($source)->load(['taxRate']),
                'homeProductsTitle' => __('theme::shop.home_products.'.(in_array($source, ['bestsellers', 'sale'], true) ? $source : 'latest')),
            ]);
        });

        $this->app->singleton(StockService::class);
        $this->app->scoped(StockLots::class);

        $this->app->make(SitemapRegistry::class)->add(function (): iterable {
            foreach (Category::query()->visible()->lazyById(200) as $category) {
                yield new SitemapUrl($category->url(), $category->updated_at);
            }

            foreach (Product::query()->visible()->lazyById(200) as $product) {
                yield new SitemapUrl($product->url(), $product->updated_at);
            }
        });

        // Krok kontrolného zoznamu „Spustenie obchodu“ na nástenke.
        $this->app->make(SetupChecklist::class)->register(new SetupStep(
            key: 'product',
            label: fn () => __('catalog::admin.setup_step.label'),
            help: fn () => __('catalog::admin.setup_step.help'),
            isDone: fn (): bool => Product::query()->exists(),
            url: fn (): ?string => ProductResource::canCreate() ? ProductResource::getUrl('create') : null,
            sort: 70,
        ));
    }
}
