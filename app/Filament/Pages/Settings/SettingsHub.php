<?php

namespace App\Filament\Pages\Settings;

use App\Filament\AdminGroup;
use App\Filament\Settings\SettingsSection;
use App\Filament\Settings\SettingsStatus;
use App\Filament\Settings\SettingsTile;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Throwable;
use UnitEnum;

/**
 * Nastavenia ako jedna stránka: dlaždice zoskupené podľa oblasti, so stavom a vyhľadávaním.
 * Dlaždicou sa stane každá stránka alebo zdroj, ktorý implementuje SettingsTile (aj z modulov).
 */
class SettingsHub extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?int $navigationSort = 0;

    protected static ?string $slug = 'settings';

    protected string $view = 'filament.pages.settings.hub';

    /** Hlavička ako na zoznamoch (na telefóne nadpis vľavo, akcie ako okrúhle ikony vpravo). */
    public function getPageClasses(): array
    {
        return ['admin-list-page'];
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminGroup::Settings;
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.settings_hub.title');
    }

    public function getTitle(): string
    {
        return __('admin.settings_hub.title');
    }

    /** Na telefóne kratší podnadpis (F-M-NastaveniaHub). */
    public function getSubheading(): string|Htmlable|null
    {
        return new HtmlString('<span class="admin-mobile-hidden">'.e(__('admin.settings_hub.intro')).'</span>'
            .'<span class="admin-mobile-only">'.e(__('admin.settings_hub.intro_short')).'</span>');
    }

    public static function canAccess(): bool
    {
        return self::tileClasses() !== [];
    }

    /**
     * Položka v menu ostane zvýraznená aj na podstránkach nastavení.
     *
     * @return string|array<string>
     */
    public static function getNavigationItemActiveRoutePattern(): string|array
    {
        $patterns = [static::getRouteName()];

        foreach (self::tileClasses(checkAccess: false) as $class) {
            $patterns[] = self::routePattern($class);
        }

        return $patterns;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('features')
                ->label(__('admin.features.title'))
                ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
                ->color('gray')
                ->extraAttributes(['class' => 'admin-icon-mobile'])->tooltip(__('admin.features.title'))
                ->visible(fn (): bool => ManageFeatures::canAccess())
                ->url(fn (): string => ManageFeatures::getUrl()),
        ];
    }

    /**
     * Dlaždice zoskupené podľa oblasti (prázdne oblasti sa vynechajú).
     *
     * @return list<array{section: SettingsSection, tiles: list<array{label: string, description: string, url: string, icon: mixed, keywords: string, status: ?SettingsStatus}>}>
     */
    public function sections(): array
    {
        return self::navigationSections();
    }

    /**
     * Rovnaké skupiny dlaždíc pre podmenu stránok nastavení (počítajú sa raz za požiadavku).
     *
     * @return list<array{section: SettingsSection, tiles: list<array<string, mixed>>}>
     */
    public static function navigationSections(): array
    {
        return once(fn () => self::buildSections());
    }

    /**
     * @return list<array{section: SettingsSection, tiles: list<array<string, mixed>>}>
     */
    private static function buildSections(): array
    {
        $grouped = [];

        foreach (self::tileClasses() as $class) {
            $grouped[$class::settingsSection()->value][] = [
                'label' => $class::getNavigationLabel(),
                'description' => $class::settingsDescription(),
                'url' => $class::getUrl(),
                'icon' => $class::getNavigationIcon() ?? Heroicon::OutlinedCog6Tooth,
                'keywords' => $class::settingsKeywords(),
                'status' => self::status($class),
                'sort' => $class::getNavigationSort() ?? 100,
                'class' => $class,
            ];
        }

        $sections = [];

        foreach (SettingsSection::cases() as $section) {
            $tiles = $grouped[$section->value] ?? [];

            if ($tiles === []) {
                continue;
            }

            usort($tiles, fn ($a, $b) => [$a['sort'], $a['label']] <=> [$b['sort'], $b['label']]);
            $sections[] = ['section' => $section, 'tiles' => $tiles];
        }

        return $sections;
    }

    /**
     * Triedy dlaždíc zaregistrované v paneli (iba zapnuté moduly), voliteľne iba tie, ku ktorým má používateľ prístup.
     *
     * @return list<class-string<SettingsTile>>
     */
    public static function tileClasses(bool $checkAccess = true): array
    {
        $panel = Filament::getCurrentOrDefaultPanel();
        $classes = [];

        foreach ([...$panel->getPages(), ...$panel->getResources()] as $class) {
            if (! is_subclass_of($class, SettingsTile::class) || (new \ReflectionClass($class))->isAbstract()) {
                continue;
            }

            if ($checkAccess && ! $class::canAccess()) {
                continue;
            }

            $classes[] = $class;
        }

        return $classes;
    }

    /** Názov trasy stránky alebo všetkých trás zdroja (zoznam, úprava…). */
    private static function routePattern(string $class): string
    {
        if (is_subclass_of($class, \Filament\Resources\Resource::class)) {
            return $class::getRouteBaseName().'.*';
        }

        return $class::getRouteName();
    }

    /** Chyba pri zisťovaní stavu (napr. chýbajúca tabuľka) nesmie zhodiť celú stránku. */
    private static function status(string $class): ?SettingsStatus
    {
        try {
            return $class::settingsStatus();
        } catch (Throwable) {
            return null;
        }
    }
}
