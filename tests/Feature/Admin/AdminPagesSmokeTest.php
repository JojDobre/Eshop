<?php

namespace Tests\Feature\Admin;

use App\Core\Events\EshopInstalled;
use App\Core\Features\FeatureToggles;
use App\Core\Features\ShopSize;
use App\Filament\Concerns\HasSidePanel;
use App\Models\SavedBlock;
use App\Settings\GeneralSettings;
use Filament\Resources\Pages\EditRecord;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Pages\Page as ResourcePage;
use Filament\Resources\Pages\ViewRecord;
use Filament\Resources\RelationManagers\RelationManagerConfiguration;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Modules\Blog\Models\Post;
use Modules\Catalog\Models\Product;
use Modules\Customers\Models\Customer;
use Modules\Invoices\InvoiceType;
use Modules\Invoices\IssueInvoice;
use Modules\Invoices\Models\Invoice;
use Modules\Orders\Models\Order;
use Modules\Payments\PaymentType;
use Tests\Feature\Shop\ShopTestCase;
use Throwable;

/**
 * Otvorí každú stránku administrácie s ukážkovými dátami a všetkými zapnutými funkciami.
 * Zachytí chyby vo formulároch, tabuľkách a widgetoch, ktoré by inak odhalil až obchodník.
 */
class AdminPagesSmokeTest extends ShopTestCase
{
    /** Stránky, ktoré nie sú obrazovkou administrácie (prihlásenie, presmerovania, súbory). */
    private const SKIPPED = ['admin/login', 'admin/password-reset/request', 'admin/password-reset/reset', 'admin/backups/google/callback',
        // Súbor (fotka k reklamácii), nie stránka – overuje ReturnsTest.
        'admin/vratenia/{returnRequest}/fotka/{index}',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        EshopInstalled::dispatch('sk', 'EUR', 'SK', true);
        $this->enableEverything();
        $this->seedActivity();
    }

    public function test_every_admin_page_opens_with_demo_data_and_all_features(): void
    {
        $this->actingAs($this->superAdmin());
        $failures = [];
        $opened = 0;

        foreach ($this->adminRoutes() as $route) {
            $url = $this->urlFor($route);

            if ($url === null) {
                $failures[] = $route->uri().': chýba záznam na otvorenie';

                continue;
            }

            try {
                $status = $this->get($url)->getStatusCode();
            } catch (Throwable $e) {
                $status = $e::class.': '.$e->getMessage();
            }

            $opened++;

            if ($status !== 200) {
                $failures[] = $url.': '.$status;
            }
        }

        $this->assertSame([], $failures);
        $this->assertGreaterThan(100, $opened);
    }

    public function test_every_admin_page_opens_in_czech_and_english(): void
    {
        foreach (['cs', 'en'] as $locale) {
            $this->actingAs($this->superAdmin(['locale' => $locale]));

            foreach ($this->adminRoutes() as $route) {
                $url = $this->urlFor($route);
                $response = $this->get($url);
                $response->assertOk();

                // Nepreložený kľúč (napr. „admin.nav.x“ alebo „catalog::admin.y“) sa nesmie zobraziť.
                $this->assertDoesNotMatchRegularExpression(
                    '/>\s*(?:[a-z_]+::)?(?:admin|validation|shop|installer)\.[a-z_]+(?:\.[a-z_]+)+\s*</',
                    $response->getContent(),
                    $url.' ('.$locale.')',
                );
            }
        }
    }

    public function test_create_and_edit_dialogs_of_every_list_open(): void
    {
        $this->actingAs($this->superAdmin());
        $failures = [];
        $checked = 0;

        foreach ($this->adminRoutes() as $route) {
            $page = $this->pageClass($route);

            if ($page === null || ! is_subclass_of($page, ListRecords::class)) {
                continue;
            }

            $instance = Livewire::test($page)->instance();
            $record = $page::getResource()::getModel()::query()->first();

            // Zoznamy so stálym bočným panelom: pridanie aj úprava v paneli.
            if (in_array(HasSidePanel::class, class_uses_recursive($page), true)) {
                $failures = [...$failures, ...$this->attempt($page.' panel', fn () => Livewire::test($page)->call('newInPanel')->assertHasNoErrors())];
                $checked++;

                if ($record !== null) {
                    $failures = [...$failures, ...$this->attempt($page.' panel edit', fn () => Livewire::test($page)->call('editInPanel', (string) $record->getKey())->assertHasNoErrors())];
                    $checked++;
                }

                continue;
            }

            $create = $instance->getAction('create');

            if ($create !== null && $create->isVisible() && ! $create->getUrl()) {
                $failures = [...$failures, ...$this->attempt($page.' create', fn () => Livewire::test($page)->mountAction('create')->assertHasNoErrors())];
                $checked++;
            }

            if ($record === null) {
                continue;
            }

            foreach (['edit', 'view'] as $action) {
                $tableAction = $instance->getTable()->getAction($action);

                if ($tableAction !== null && $tableAction->record($record)->isVisible() && ! $tableAction->getUrl()) {
                    $failures = [...$failures, ...$this->attempt($page.' '.$action, fn () => Livewire::test($page)->mountTableAction($action, $record)->assertHasNoErrors())];
                    $checked++;
                }
            }
        }

        $this->assertSame([], $failures);
        $this->assertGreaterThan(20, $checked);
    }

    public function test_relation_managers_of_every_edit_page_render(): void
    {
        $this->actingAs($this->superAdmin());
        $failures = [];
        $checked = 0;

        foreach ($this->adminRoutes() as $route) {
            $page = $this->pageClass($route);

            if ($page === null || (! is_subclass_of($page, EditRecord::class) && ! is_subclass_of($page, ViewRecord::class))) {
                continue;
            }

            $resource = $page::getResource();
            $record = $resource::getModel()::query()->first();

            foreach ($resource::getRelations() as $manager) {
                $manager = $manager instanceof RelationManagerConfiguration ? $manager->relationManager : $manager;
                $failures = [...$failures, ...$this->attempt($manager, function () use ($manager, $record, $page): void {
                    $parameters = ['ownerRecord' => $record, 'pageClass' => $page];
                    $instance = Livewire::test($manager, $parameters)->assertOk()->instance();
                    $related = $instance->getTable()->getRelationship()->first();
                    $create = $instance->getTable()->getAction('create');

                    if ($create !== null && $create->isVisible()) {
                        Livewire::test($manager, $parameters)->mountTableAction('create')->assertHasNoErrors();
                    }

                    $edit = $instance->getTable()->getAction('edit');

                    if ($related !== null && $edit !== null && $edit->record($related)->isVisible()) {
                        Livewire::test($manager, $parameters)->mountTableAction('edit', $related)->assertHasNoErrors();
                    }
                })];
                $checked++;
            }
        }

        $this->assertSame([], $failures);
        $this->assertGreaterThan(5, $checked);
    }

    /**
     * @return list<string>
     */
    private function attempt(string $label, \Closure $check): array
    {
        try {
            $check();
        } catch (Throwable $e) {
            return [$label.': '.Str::limit($e->getMessage(), 300)];
        }

        return [];
    }

    /** @return class-string|null */
    private function pageClass(RoutingRoute $route): ?string
    {
        $page = $route->getAction('uses');

        return is_string($page) && class_exists($page = Str::before($page, '@')) ? $page : null;
    }

    /** Zapne všetky moduly a funkcie, ktoré sa dajú zapnúť bez ďalšieho nastavenia. */
    private function enableEverything(): void
    {
        app(ShopSize::class)->apply('large');

        foreach (app(FeatureToggles::class)->grouped() as $group) {
            foreach ($group['toggles'] as $toggle) {
                try {
                    ($toggle->set)(true);
                } catch (Throwable) {
                    // Funkcia potrebuje ďalšie nastavenie (napr. API kľúč) – ostane vypnutá.
                }
            }
        }
    }

    /** Objednávka, faktúra, reklamácia, zákazník, článok a uložený blok pre stránky detailu. */
    private function seedActivity(): void
    {
        $settings = app(GeneralSettings::class);
        $settings->theme_editor_enabled = true;
        $settings->save();

        $customer = Customer::query()->create(['name' => 'Jana Nováková', 'email' => 'jana@example.com', 'password' => 'tajne123']);
        $product = Product::query()->whereHas('prices')->firstOrFail();

        $this->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1]);
        $this->post(route('checkout.store'), $this->checkoutData(['payment_method_id' => $this->payment(PaymentType::BankTransfer)->id]));
        $order = Order::query()->latest('id')->firstOrFail();
        $order->update(['customer_id' => $customer->id]);

        app(IssueInvoice::class)->forOrder($order, InvoiceType::Invoice);
        $this->post(route('returns.store', $order->token), ['type' => 'complaint', 'quantities' => [$order->items->first()->id => 1], 'reason' => 'Nefunguje.', 'preferred_resolution' => 'refund']);

        Post::query()->create(['name' => 'Ako pražíme kávu', 'status' => Post::PUBLISHED, 'published_at' => now()->subDay()]);
        SavedBlock::query()->create(['name' => 'Výhody', 'blocks' => []]);
        auth()->logout();
    }

    /**
     * @return list<RoutingRoute>
     */
    private function adminRoutes(): array
    {
        return collect(Route::getRoutes()->getRoutes())
            ->filter(fn (RoutingRoute $route): bool => in_array('GET', $route->methods(), true)
                && Str::is(['admin', 'admin/*'], $route->uri())
                && ! in_array($route->uri(), self::SKIPPED, true))
            ->values()
            ->all();
    }

    private function urlFor(RoutingRoute $route): ?string
    {
        $parameters = [];

        foreach ($route->parameterNames() as $name) {
            $value = match ($name) {
                'theme' => 'studio',
                'invoice' => Invoice::query()->value('id'),
                'record' => $this->recordKey($route),
                default => null,
            };

            if ($value === null) {
                return null;
            }

            $parameters[$name] = $value;
        }

        return '/'.preg_replace_callback('/\{(\w+)\??\}/', fn (array $m): string => (string) $parameters[$m[1]], $route->uri());
    }

    private function recordKey(RoutingRoute $route): mixed
    {
        $page = $route->getAction('uses');
        $page = is_string($page) ? Str::before($page, '@') : null;

        if ($page === null || ! is_subclass_of($page, ResourcePage::class)) {
            return null;
        }

        $model = $page::getResource()::getModel();

        return $model::query()->getModel()->newQuery()->value((new $model)->getRouteKeyName());
    }
}
