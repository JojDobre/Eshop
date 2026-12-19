<?php

namespace App\Filament\Pages\Settings;

use App\Filament\AdminGroup;
use App\Filament\Navigation\EshopNavigationManager;
use App\Filament\Settings\InSettingsHub;
use App\Filament\Settings\SettingsSection;
use App\Filament\Settings\SettingsTile;
use App\Settings\GeneralSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Navigation\NavigationManager;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;

/**
 * Výber položiek menu administrácie, ktoré sa nemajú zobrazovať (napr. Výrobcovia, keď ich obchod nepoužíva).
 */
class ManageAdminMenu extends Page implements SettingsTile
{
    use InSettingsHub;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBars3;

    protected static ?int $navigationSort = 90;

    protected static ?string $slug = 'settings/admin-menu';

    protected string $view = 'filament.pages.settings.admin-menu';

    /** Hlavička ako na zoznamoch (na telefóne nadpis vľavo, akcie ako okrúhle ikony vpravo). */
    public function getPageClasses(): array
    {
        return ['admin-list-page'];
    }

    /** @var array<string, mixed> */
    public array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->can('settings.manage') ?? false;
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminGroup::Settings;
    }

    public static function getNavigationParentItem(): ?string
    {
        return ManageGeneralSettings::getNavigationLabel();
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.admin_menu.title');
    }

    public function getTitle(): string
    {
        return __('admin.admin_menu.title');
    }

    public function getSubheading(): ?string
    {
        return __('admin.admin_menu.intro');
    }

    public function mount(): void
    {
        $hidden = app(GeneralSettings::class)->admin_hidden_navigation;

        $this->data = ['hidden' => collect($this->groups())->mapWithKeys(fn (array $options, string $group) => [md5($group) => array_values(array_intersect(array_keys($options), $hidden))])->all()];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('reset')
                ->label(__('admin.admin_menu.reset'))
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->extraAttributes(['class' => 'admin-icon-mobile'])->tooltip(__('admin.admin_menu.reset'))
                ->action(fn () => $this->data['hidden'] = array_map(fn () => [], $this->data['hidden'] ?? [])),
            Action::make('headerSave')
                ->label(__('admin.admin_menu.save'))
                // Telefón (F-M-AdminMenu): plávajúce tlačidlo dole.
                ->extraAttributes(['class' => 'admin-floating-mobile'])
                ->action(fn () => $this->save()),
        ];
    }

    /**
     * Skupiny menu pre zobrazenie: [hash => [label, icon, items => [kľúč => názov]]].
     *
     * @return array<string, array{label: string, icon: mixed, items: array<string, string>}>
     */
    public function menuGroups(): array
    {
        $icons = collect(AdminGroup::cases())->mapWithKeys(fn (AdminGroup $group) => [$group->label() => $group->icon()]);

        return collect($this->groups())->mapWithKeys(fn (array $items, string $group) => [md5($group) => [
            'label' => $group,
            'icon' => $icons[$group] ?? Heroicon::OutlinedSquares2x2,
            'items' => $items,
        ]])->all();
    }

    /** Skryje alebo zobrazí položku menu (uloží sa tlačidlom Uložiť). */
    public function toggleItem(string $group, string $key): void
    {
        $hidden = $this->data['hidden'][$group] ?? [];

        $this->data['hidden'][$group] = in_array($key, $hidden, true)
            ? array_values(array_diff($hidden, [$key]))
            : [...$hidden, $key];
    }

    /**
     * Položky menu podľa skupín: [skupina => [kľúč => názov]].
     *
     * @return array<string, array<string, string>>
     */
    private function groups(): array
    {
        $manager = app(NavigationManager::class);
        $groups = [];

        $items = collect($manager instanceof EshopNavigationManager ? $manager->getAllNavigationItems() : []);
        $label = function ($item): string {
            $label = $item->getLabel();

            return $label instanceof Htmlable ? strip_tags($label->toHtml()) : (string) $label;
        };
        // Poradie ako v menu: podľa poradia položky (podpoložky hneď za svojím rodičom).
        $sorts = $items->mapWithKeys(fn ($item) => [$label($item) => $item->getSort() ?? 0]);
        $items = $items->sortBy(fn ($item) => [
            $item->getParentItem() ? ($sorts[$item->getParentItem()] ?? 0) : ($item->getSort() ?? 0),
            $item->getParentItem() ? 1 : 0,
            $item->getSort() ?? 0,
            $label($item),
        ]);

        foreach ($items as $item) {
            $key = EshopNavigationManager::key($item);

            if (in_array($key, EshopNavigationManager::ALWAYS_VISIBLE, true)) {
                continue;
            }

            $group = $item->getGroup();
            $groupLabel = $group instanceof UnitEnum && method_exists($group, 'label') ? $group->label() : (string) $group;
            // Podpoložky sa zobrazia vlastným názvom (ako v menu).
            $groups[$groupLabel ?: __('admin.admin_menu.other')][$key] = $label($item);
        }

        // Skupiny aj položky v poradí ako v menu.
        $order = array_map(fn (AdminGroup $group) => $group->label(), AdminGroup::cases());
        uksort($groups, fn ($a, $b) => (array_search($a, $order, true) === false ? 99 : array_search($a, $order, true)) <=> (array_search($b, $order, true) === false ? 99 : array_search($b, $order, true)));

        return $groups;
    }

    public function save(): void
    {
        // Každá skupina má vlastný zoznam – spoja sa do jedného.
        $hidden = collect($this->data['hidden'] ?? [])->flatten()->filter()->unique()->values()->all();
        $settings = app(GeneralSettings::class);
        $settings->admin_hidden_navigation = $hidden;
        $settings->save();

        Notification::make()->success()->title(__('admin.admin_menu.saved'))->send();
        $this->redirect(self::getUrl());
    }

    /** Bez bočného podmenu nastavení – karty skupín potrebujú celú šírku (ako v návrhu). */
    public function getSubNavigation(): array
    {
        return [];
    }

    public static function settingsSection(): SettingsSection
    {
        return SettingsSection::Advanced;
    }

    protected static function settingsLangKey(): string
    {
        return 'admin.settings_hub.tiles.admin_menu';
    }
}
