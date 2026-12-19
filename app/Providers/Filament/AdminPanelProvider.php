<?php

namespace App\Providers\Filament;

use App\Core\Installer\Installation;
use App\Core\Modules\ModuleManager;
use App\Filament\AdminGroup;
use App\Filament\BrandPalette;
use App\Filament\NewRecordTitle;
use App\Filament\Pages\Auth\EditProfile;
use App\Filament\Pages\Dashboard;
use App\Filament\Tables\HasListSort;
use App\Http\Controllers\Admin\GoogleDriveCallbackController;
use App\Http\Middleware\EnsureInstalled;
use App\Http\Middleware\SetAdminLocale;
use App\Settings\BrandingSettings;
use App\Settings\GeneralSettings;
use Filament\Actions\BulkAction;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Enums\UserMenuPosition;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\BasePage;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\ColumnManagerLayout;
use Filament\Tables\Table;
use Filament\Tables\View\TablesRenderHook;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Livewire\Livewire;
use Throwable;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        $panel->default()->id('admin');

        $this->discoverModuleComponents($panel);

        // Tlačidlo Uložiť zostáva pri dlhých formulároch stále na dosah (aj na mobile).
        BasePage::stickyFormActions();

        // Tlačidlo „Pridať produkt“ a okno „Nový produkt“ s prirodzeným textom, ak je preložený.
        CreateAction::configureUsing(function (CreateAction $action): void {
            $action
                ->label(fn () => NewRecordTitle::addLabel($action->getModel()) ?? __('filament-actions::create.single.label'))
                ->modalHeading(fn () => NewRecordTitle::for($action->getModel()) ?? __('filament-actions::create.single.modal.heading', ['label' => $action->getTitleCaseModelLabel()]));
        });

        // Samostatné hromadné akcie sa zobrazia v lište výberu (pozri háčik nižšie), nie v lište nad tabuľkou.
        // Kôš ako obrysová ikona (návrh), aj v menu riadka.
        DeleteAction::configureUsing(fn (DeleteAction $action) => $action->icon(Heroicon::OutlinedTrash));
        BulkAction::configureUsing(fn (BulkAction $action) => $action->extraAttributes(['data-admin-bulk' => true], merge: true));

        // Výber zobrazených stĺpcov sa otvára v okne (aj z ponuky „Nastavenia ⌄“ v hlavičke zoznamu).
        Table::configureUsing(fn (Table $table) => $table->columnManagerLayout(ColumnManagerLayout::Modal)
            ->emptyStateIcon(Heroicon::OutlinedInbox));

        return $panel
            ->path('admin')
            ->login()
            // Návrat z prihlásenia do Google (zálohy na Google Disk).
            ->authenticatedRoutes(fn () => Route::get('backups/google/callback', GoogleDriveCallbackController::class)->name('backups.google.callback'))
            ->passwordReset()
            ->profile(EditProfile::class, isSimple: false)
            // Dvojfaktorové prihlásenie si každý používateľ zapne v profile (nepovinné).
            ->multiFactorAuthentication([AppAuthentication::make()->recoverable()])
            ->brandName(fn () => $this->general()?->shop_name ?? 'E-shop')
            ->brandLogo(fn () => $this->branding()?->logoUrl())
            ->darkModeBrandLogo(fn () => $this->branding()?->darkLogoUrl())
            ->brandLogoHeight('2rem')
            ->favicon(fn () => $this->branding()?->faviconUrl())
            ->colors(fn () => [
                'primary' => BrandPalette::fromHex($this->branding()?->primaryColor() ?? BrandingSettings::DEFAULT_PRIMARY_COLOR),
                'gray' => Color::Zinc,
            ])
            // Písmo je uložené priamo na hostingu (nie z externej služby), kvôli GDPR.
            ->font('Inter Variable', url: fn () => Vite::asset('resources/css/admin-font.css'), provider: LocalFontProvider::class)
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->renderHook(PanelsRenderHook::BODY_END, fn () => view('filament.hooks.responsive-tables'))
            ->renderHook(PanelsRenderHook::BODY_END, fn () => view('filament.hooks.maintenance-notice'))
            // Rám administrácie: drobčeky, zvonček a obchod v hornej lište, verzia pod menom,
            // na tablete bočný pás a na mobile spodná lišta s ponukou „Viac“.
            ->renderHook(PanelsRenderHook::TOPBAR_START, fn () => view('filament.hooks.topbar-breadcrumbs'))
            ->renderHook(PanelsRenderHook::GLOBAL_SEARCH_AFTER, fn () => view('filament.hooks.topbar-actions'))
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => view('filament.hooks.user-menu-version'))
            ->renderHook(PanelsRenderHook::SIDEBAR_NAV_START, fn () => view('filament.hooks.sidebar-groups'))
            ->renderHook(PanelsRenderHook::SIDEBAR_LOGO_BEFORE, fn () => view('filament.hooks.brand-mark'))
            ->renderHook(PanelsRenderHook::BODY_END, fn () => filament()->auth()->check() ? view('filament.hooks.mobile-nav') : '')
            // Lišta výberu: zaškrtávacie pole (zrušiť výber) a hromadné akcie vpravo, ako v návrhu.
            ->renderHook(TablesRenderHook::SELECTION_INDICATOR_ACTIONS_AFTER, function () {
                $table = Livewire::current();
                $actions = $table instanceof HasTable && ! $table->isTableReordering()
                    ? array_filter($table->getTable()->getToolbarActions(), fn ($action) => $action instanceof BulkAction && $action->isVisible())
                    : [];

                return $actions === [] ? '' : view('filament.hooks.bulk-bar', ['actions' => $actions]);
            })
            // Rýchly filter a tlačidlá v lište pred triedením (F-Clanky „Kategória“, F-Subory „Zmazať nepoužívané“).
            ->renderHook(TablesRenderHook::TOOLBAR_COLUMN_MANAGER_TRIGGER_BEFORE, function () {
                $table = Livewire::current();

                return $table instanceof HasTable && ($table->getTable()->isFilterable() || $table->getTable()->hasColumnManager()) ? self::toolbarExtras($table) : '';
            })
            // Triedenie zoznamu tlačidlom vpravo v lište („Najnovšie“), ak ho stránka zoznamu ponúka.
            ->renderHook(TablesRenderHook::TOOLBAR_COLUMN_MANAGER_TRIGGER_BEFORE, function (array $scopes) {
                $page = collect($scopes)->first(fn (string $scope) => in_array(HasListSort::class, class_uses_recursive($scope), true));

                return $page ? view('filament.hooks.list-sort', ['sorts' => $page::listSorts()]) : '';
            })
            // Vlastný obsah na konci lišty tabuľky (napr. „Rozbaliť všetko“ v strome kategórií).
            ->renderHook(TablesRenderHook::TOOLBAR_END, function () {
                $page = Livewire::current();

                return $page !== null && method_exists($page, 'tableToolbarEnd') ? $page->tableToolbarEnd() : '';
            })
            // Tabuľka bez filtrov a správcu stĺpcov (F-Sklady): miesto pre tlačidlá vpravo sa nevykreslí, triedenie ide za vyhľadávanie.
            ->renderHook(TablesRenderHook::TOOLBAR_SEARCH_AFTER, function (array $scopes) {
                $page = collect($scopes)->first(fn (string $scope) => in_array(HasListSort::class, class_uses_recursive($scope), true));
                $table = Livewire::current();

                if (! $table instanceof HasTable || $table->getTable()->isFilterable() || $table->getTable()->hasColumnManager()) {
                    return '';
                }

                if (! $page) {
                    return self::toolbarExtras($table);
                }

                return self::toolbarExtras($table).view('filament.hooks.list-sort', [
                    'sorts' => $page::listSorts(),
                    'reorderLabel' => $table->getTable()->isReorderable() && method_exists($table, 'reorderLabel') ? $table->reorderLabel() : null,
                ]);
            })
            // Tabuľky s úchytom na presúvanie: namiesto prepínača režimu radenia nápoveda „Poradie zmeníte potiahnutím“.
            ->renderHook(TablesRenderHook::TOOLBAR_REORDER_TRIGGER_BEFORE, function () {
                $table = Livewire::current();

                return $table instanceof HasTable && $table->getTable()->getColumn('admin_drag') !== null && ! $table->isTableReordering()
                    && $table->getTableRecords()->isNotEmpty()
                    ? new HtmlString('<span class="admin-reorder-hint">'.e(method_exists($table, 'reorderHint') ? $table->reorderHint() : __('admin.list.reorder_hint')).'</span>'
                        .'<span class="admin-mrow-head"><span>'.e(__('admin.list.order_in_shop')).'</span><span>'.e(__('admin.list.reorder_hint_mobile')).'</span></span>')
                    : '';
            })
            // Obsah pod lištou tabuľky, ak ho stránka ponúka (F-M-Clanky: rozcestník na mobile).
            ->renderHook(TablesRenderHook::TOOLBAR_AFTER, function () {
                $page = Livewire::current();

                return $page !== null && method_exists($page, 'tableToolbarAfter') ? $page->tableToolbarAfter() : '';
            })
            // Nápoveda vpravo v lište tabuľky (F-Stranky: „Poradie v päte zmeníte v úprave stránky“).
            ->renderHook(TablesRenderHook::TOOLBAR_END, function () {
                $page = Livewire::current();

                return $page !== null && method_exists($page, 'toolbarHint')
                    ? new HtmlString('<span class="admin-reorder-hint admin-toolbar-hint">'.e($page->toolbarHint()).'</span>')
                    : '';
            })
            // Mobil (F-M-Stitky, F-M-Stavy…): posledný riadok zoznamu „+ Nový …“ otvorí pridanie v paneli.
            ->renderHook(TablesRenderHook::CONTENT_AFTER, function () {
                $page = Livewire::current();
                $label = $page !== null && method_exists($page, 'panelMobileNewLabel') ? $page->panelMobileNewLabel() : null;

                return $label === null ? '' : view('filament.tables.mobile-new-row', [
                    'label' => $label,
                    'empty' => $page instanceof HasTable && $page->getTableRecords()->isEmpty(),
                ]);
            })
            ->userMenu(position: UserMenuPosition::Sidebar)
            ->globalSearchKeyBindings(['mod+k'])
            ->globalSearchFieldSuffix(fn () => __('admin.shell.search_shortcut'))
            ->sidebarWidth('15.25rem')
            ->maxContentWidth('7xl')
            // Upozornenie pred odchodom zo stránky s neuloženými zmenami vo formulári.
            ->unsavedChangesAlerts()
            ->navigationGroups(collect(AdminGroup::cases())->mapWithKeys(fn (AdminGroup $group) => [
                $group->name => NavigationGroup::make()->label(fn () => $group->label()),
            ])->all())
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                EnsureInstalled::class,
                SetAdminLocale::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }

    /**
     * Administrácia modulov: zdroje, stránky a widgety z adresára src/Filament každého zapnutého modulu.
     */
    private function discoverModuleComponents(Panel $panel): void
    {
        foreach (app(ModuleManager::class)->active() as $module) {
            $directory = $module->sourcePath().'/Filament';

            if ($module->namespace === null || ! is_dir($directory)) {
                continue;
            }

            $namespace = $module->namespace.'Filament';

            if (is_dir($directory.'/Resources')) {
                $panel->discoverResources(in: $directory.'/Resources', for: $namespace.'\\Resources');
            }

            if (is_dir($directory.'/Pages')) {
                $panel->discoverPages(in: $directory.'/Pages', for: $namespace.'\\Pages');
            }

            if (is_dir($directory.'/Widgets')) {
                $panel->discoverWidgets(in: $directory.'/Widgets', for: $namespace.'\\Widgets');
            }
        }
    }

    private function general(): ?GeneralSettings
    {
        return $this->settings(GeneralSettings::class);
    }

    private function branding(): ?BrandingSettings
    {
        return $this->settings(BrandingSettings::class);
    }

    /**
     * Nastavenia sa dajú čítať až po inštalácii (pred ňou ešte neexistuje databáza).
     *
     * @template T of object
     *
     * @param  class-string<T>  $class
     * @return T|null
     */
    private function settings(string $class): ?object
    {
        if (! app(Installation::class)->isInstalled()) {
            return null;
        }

        try {
            return app($class);
        } catch (Throwable) {
            return null;
        }
    }

    /** Rýchly filter (toolbarFilter) a tlačidlá (tableToolbarActions) stránky do lišty tabuľky. */
    private static function toolbarExtras(object $page): string
    {
        $html = method_exists($page, 'toolbarFilter') ? view('filament.hooks.toolbar-filter', ['filter' => $page->toolbarFilter()])->render() : '';

        if (method_exists($page, 'tableToolbarActions')) {
            $html .= '<div class="admin-toolbar-actions">'.collect($page->tableToolbarActions())->map(fn ($action) => $action->toHtml())->implode('').'</div>';
        }

        return $html;
    }
}
