<?php

namespace App\Filament\Shell;

use App\Core\Eshop;
use App\Filament\AdminGroup;
use App\Filament\Navigation\EshopNavigationManager;
use App\Filament\NewRecordTitle;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Navigation\NavigationManager;
use Filament\Pages\Dashboard;
use Filament\Pages\Page;
use Filament\Resources\Pages\CreateRecord;
use Filament\Resources\Pages\Page as ResourcePage;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;
use Throwable;

/**
 * Údaje pre rám administrácie: drobčeková navigácia v hornej lište, zvonček s tým, čo čaká na
 * vybavenie, spodná lišta na mobile, bočný pás na tablete a ponuka „Viac“.
 * Všetko sa skladá z položiek menu, takže moduly nič navyše registrovať nemusia.
 */
class AdminShell
{
    /** Položky spodnej lišty (mobil) a bočného pásu (tablet) podľa cesty; prvá dostupná z každej dvojice. */
    private const BAR = [['orders'], ['products'], ['form-submissions', 'customers']];

    /**
     * Drobčeky: skupina, zoznam (odkaz) a záznam alebo podstránka.
     *
     * @return list<array{label: string, url: ?string}>
     */
    public static function breadcrumbs(): array
    {
        $class = self::currentPageClass();

        if ($class === null || is_a($class, Dashboard::class, true)) {
            return [['label' => __('filament-panels::pages/dashboard.title'), 'url' => null]];
        }

        try {
            if (is_a($class, ResourcePage::class, true)) {
                return self::resourceBreadcrumbs($class);
            }

            if (is_a($class, Page::class, true)) {
                $group = $class::getNavigationGroup();

                return array_values(array_filter([
                    self::groupCrumb($group),
                    ['label' => (string) $class::getNavigationLabel(), 'url' => null],
                ]));
            }
        } catch (Throwable) {
            // Drobčeky sú len pomôcka, chyba pri ich skladaní nesmie zhodiť stránku.
        }

        return [];
    }

    /**
     * @param  class-string<ResourcePage>  $class
     * @return list<array{label: string, url: ?string}>
     */
    private static function resourceBreadcrumbs(string $class): array
    {
        $resource = $class::getResource();
        $crumbs = array_values(array_filter([self::groupCrumb($resource::getNavigationGroup())]));
        $index = $resource::hasPage('index') ? $resource::getUrl('index') : null;
        $isIndex = $index !== null && $class === ($resource::getPages()['index'] ?? null)?->getPage();

        $crumbs[] = ['label' => (string) $resource::getNavigationLabel(), 'url' => $isIndex ? null : $index];

        if ($isIndex) {
            return $crumbs;
        }

        if (is_a($class, CreateRecord::class, true)) {
            $crumbs[] = ['label' => NewRecordTitle::for($resource::getModel()) ?? __('filament-panels::resources/pages/create-record.title', ['label' => $resource::getTitleCaseModelLabel()]), 'url' => null];

            return $crumbs;
        }

        $key = Route::current()?->parameter('record');

        if ($key !== null) {
            $record = $key instanceof Model ? $key : $resource::resolveRecordRouteBinding($key);

            if ($record instanceof Model) {
                $title = $resource::getRecordTitle($record);
                $crumbs[] = ['label' => $title instanceof Htmlable ? strip_tags($title->toHtml()) : (string) $title, 'url' => null];
            }
        }

        return $crumbs;
    }

    /**
     * @return array{label: string, url: ?string}|null
     */
    private static function groupCrumb(mixed $group): ?array
    {
        if ($group instanceof AdminGroup) {
            return ['label' => $group->label(), 'url' => null];
        }

        return is_string($group) && $group !== '' ? ['label' => $group, 'url' => null] : null;
    }

    /** Trieda stránky, ktorá sa práve zobrazuje (pri prvom načítaní stránky). */
    private static function currentPageClass(): ?string
    {
        $route = Route::current();

        if ($route === null) {
            return null;
        }

        $uses = $route->getAction('uses');
        $class = is_string($uses) ? explode('@', $uses)[0] : null;

        return $class !== null && class_exists($class) ? $class : null;
    }

    /**
     * Čo čaká na vybavenie: položky menu s počtom (nové objednávky, správy, reklamácie…).
     *
     * @return list<array{label: string, badge: string, url: string}>
     */
    public static function attention(): array
    {
        $list = [];

        foreach (self::groups() as $group) {
            foreach ($group['items'] as $item) {
                if ($item['badge'] !== null && ! isset($list[$item['url']])) {
                    $list[$item['url']] = ['label' => $item['label'], 'badge' => $item['badge'], 'url' => $item['url']];
                }
            }
        }

        return array_values($list);
    }

    /**
     * Položky spodnej lišty a bočného pásu: nástenka a najčastejšie zoznamy.
     *
     * @return list<array{label: string, short: string, icon: mixed, url: string, badge: ?string, active: bool}>
     */
    public static function bar(bool $rail = false): array
    {
        $items = self::flatItems();
        $bar = [];

        $dashboard = $items[''] ?? null;

        if ($dashboard !== null) {
            $bar[] = [...$dashboard, 'short' => __('admin.shell.overview')];
        }

        foreach (self::BAR as $choices) {
            foreach ($choices as $key) {
                if (isset($items[$key])) {
                    $bar[] = $key === 'form-submissions'
                        // Správy majú v lište ikonu bubliny (podľa návrhu).
                        ? [...$items[$key], 'short' => __('admin.shell.messages'), 'icon' => 'heroicon-o-chat-bubble-left']
                        : [...$items[$key], 'short' => $items[$key]['label']];

                    break;
                }
            }
        }

        // Bočný pás na tablete má navyše zákazníkov (spodná lišta na mobile je užšia).
        $keys = array_column($bar, 'key');

        if ($rail && isset($items['customers']) && ! in_array('customers', $keys, true)) {
            $bar[] = [...$items['customers'], 'short' => $items['customers']['label']];
        }

        return $bar;
    }

    /** Odkaz na nastavenia (posledná položka menu), ak sú dostupné. */
    public static function settings(): ?array
    {
        return self::flatItems()['settings'] ?? null;
    }

    /**
     * Celé menu po skupinách (pre ponuku „Viac“), položky s pôvodnými ikonami.
     *
     * @return list<array{label: ?string, items: list<array{key: string, label: string, icon: mixed, url: string, badge: ?string, active: bool}>}>
     */
    public static function groups(): array
    {
        // Menu sa zostaví raz za požiadavku (statická premenná by si pamätala aktívnu položku
        // a skryté položky z predchádzajúcej požiadavky, napr. v testoch).
        $attributes = request()->attributes;

        if ($attributes->has('eshop.admin-shell.groups')) {
            return $attributes->get('eshop.admin-shell.groups');
        }

        // Položky sa zaregistrujú až pri prvom zostavení menu cez panel.
        filament()->getCurrentOrDefaultPanel()->getNavigation();

        $manager = app(NavigationManager::class);
        $groups = $manager instanceof EshopNavigationManager ? $manager->getGroupsWithIcons() : $manager->get();

        $groups = array_values(array_map(fn (NavigationGroup $group): array => [
            'label' => ($label = $group->getLabel()) instanceof Htmlable ? $label->toHtml() : $label,
            'items' => array_values(array_map(fn (NavigationItem $item): array => [
                'key' => EshopNavigationManager::key($item),
                'label' => (string) (($label = $item->getLabel()) instanceof Htmlable ? strip_tags($label->toHtml()) : $label),
                'icon' => $item->getIcon(),
                'url' => (string) $item->getUrl(),
                'badge' => filled($badge = $item->getBadge()) ? (string) $badge : null,
                'active' => $item->isActive(),
            ], $group->getItems())),
        ], $groups));
        $attributes->set('eshop.admin-shell.groups', $groups);

        return $groups;
    }

    /**
     * @return array<string, array{key: string, label: string, icon: mixed, url: string, badge: ?string, active: bool}>
     */
    private static function flatItems(): array
    {
        $items = [];

        foreach (self::groups() as $group) {
            foreach ($group['items'] as $item) {
                $items[$item['key']] ??= $item;
                $items[$item['key']]['active'] = $items[$item['key']]['active'] || $item['active'];
            }
        }

        return $items;
    }

    /** Adresa obchodu (tlačidlo „Obchod“ v hornej lište). */
    public static function storeUrl(): string
    {
        return url('/');
    }

    public static function version(): string
    {
        return Eshop::VERSION;
    }
}
