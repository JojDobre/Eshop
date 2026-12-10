<?php

namespace App\Filament\Navigation;

use App\Filament\AdminGroup;
use App\Settings\GeneralSettings;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Navigation\NavigationManager;
use Throwable;

/**
 * Menu administrácie bez položiek, ktoré si obchodník skryl (Nastavenia → Obchod → Menu administrácie).
 * Skrytá položka je stále dostupná cez priamu adresu – nejde o oprávnenie, iba o prehľadnosť.
 */
class EshopNavigationManager extends NavigationManager
{
    /** Položky, ktoré sa nedajú skryť (inak by sa nedalo vrátiť späť). */
    public const ALWAYS_VISIBLE = ['', 'settings'];

    /** Najčastejšie zoznamy pripnuté hore v menu (cesta v administrácii), zároveň ostávajú vo svojej skupine. */
    public const PINNED = ['orders', 'products', 'customers'];

    /**
     * Menu podľa návrhu: nástenka a pripnuté zoznamy hore, skupiny s ikonou a plochým zoznamom
     * položiek (bez vnorených podpoložiek), nastavenia ako samostatná položka na konci.
     *
     * @return array<NavigationGroup>
     */
    public function get(): array
    {
        return $this->build(withGroupIcons: true);
    }

    /**
     * To isté menu, ale položky v skupinách si nechajú vlastné ikony (ponuka „Viac“ na mobile).
     *
     * @return array<NavigationGroup>
     */
    public function getGroupsWithIcons(): array
    {
        return $this->build(withGroupIcons: false);
    }

    /**
     * @return array<NavigationGroup>
     */
    private function build(bool $withGroupIcons): array
    {
        $groups = parent::get();

        if ($this->panel->hasNavigationBuilder()) {
            return $groups;
        }

        // Pripnuté zoznamy: kópia položky zo skupiny (s ikonou a počtom); v skupine ostane bez počtu.
        $top = [];

        foreach (self::PINNED as $key) {
            foreach ($groups as $group) {
                foreach ($group->getItems() as $item) {
                    if (filled($group->getLabel()) && self::key($item) === $key) {
                        $top[$key] = (clone $item)->childItems([]);
                    }
                }
            }
        }

        $sections = [];
        $settings = [];

        foreach ($groups as $group) {
            $items = [];

            foreach ($group->getItems() as $item) {
                $children = $item->getChildItems();
                $items[] = $item->childItems([]);

                foreach ($children as $child) {
                    $items[] = $child;
                }
            }

            usort($items, fn (NavigationItem $a, NavigationItem $b): int => $a->getSort() <=> $b->getSort());

            $label = $group->getLabel();

            if (blank($label)) {
                $top = [...$items, ...array_values($top)];

                continue;
            }

            if ($label === AdminGroup::Settings->label()) {
                // Na konci menu len rozcestník nastavení; ostatné stránky nastavení sú v ňom.
                $hub = array_values(array_filter($items, fn (NavigationItem $item): bool => self::key($item) === 'settings'));
                $settings = [...$settings, ...($hub !== [] ? $hub : $items)];

                continue;
            }

            $case = collect(AdminGroup::cases())->first(fn (AdminGroup $case): bool => $case->label() === $label);

            foreach ($items as $item) {
                if ($withGroupIcons) {
                    $item->icon(null)->activeIcon(null);
                }

                if (in_array(self::key($item), self::PINNED, true)) {
                    $item->badge(null);
                }
            }

            $sections[] = $group->icon($withGroupIcons ? $case?->icon() : null)->items($items);
        }

        // Prvá skupina nesie nadpis „Správa“ (zobrazí ho CSS cez atribút).
        if ($sections !== []) {
            $sections[0]->extraSidebarAttributes(['data-section-label' => __('admin.navigation.manage')]);
        }

        return array_values(array_filter([
            filled($top) ? NavigationGroup::make()->items(array_values($top)) : null,
            ...$sections,
            filled($settings) ? NavigationGroup::make()->items($settings)->extraSidebarAttributes(['class' => 'admin-nav-settings']) : null,
        ]));
    }

    /**
     * @return array<NavigationItem>
     */
    public function getNavigationItems(): array
    {
        $hidden = self::hidden();

        if ($hidden === []) {
            return parent::getNavigationItems();
        }

        return array_values(array_filter(parent::getNavigationItems(), fn (NavigationItem $item): bool => ! in_array(self::key($item), $hidden, true)));
    }

    /**
     * Všetky položky (aj skryté) – pre stránku s nastavením menu.
     *
     * @return array<NavigationItem>
     */
    public function getAllNavigationItems(): array
    {
        // Položky sa registrujú až pri prvom zostavení menu (cez panel, ktorý ich odovzdá tomuto správcovi).
        if (! $this->isNavigationMounted) {
            filament()->getCurrentOrDefaultPanel()->getNavigation();
        }

        return parent::getNavigationItems();
    }

    /** Kľúč položky: cesta v administrácii bez „/admin/“. */
    public static function key(NavigationItem $item): string
    {
        $path = trim((string) parse_url((string) $item->getUrl(), PHP_URL_PATH), '/');
        $admin = trim((string) parse_url(url(filament()->getCurrentOrDefaultPanel()->getPath()), PHP_URL_PATH), '/');

        return trim($admin !== '' && str_starts_with($path, $admin) ? substr($path, strlen($admin)) : $path, '/');
    }

    /**
     * @return list<string>
     */
    public static function hidden(): array
    {
        try {
            return array_values(array_diff((array) app(GeneralSettings::class)->admin_hidden_navigation, self::ALWAYS_VISIBLE));
        } catch (Throwable) {
            return [];
        }
    }
}
