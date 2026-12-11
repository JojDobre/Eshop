<?php

namespace App\Filament\Settings;

use App\Filament\Pages\Settings\SettingsHub;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Enums\SubNavigationPosition;
use Illuminate\Support\Facades\Lang;

/**
 * Predvolené správanie dlaždice nastavení: bez vlastnej položky v menu, popis a kľúčové slová
 * z prekladov pod kľúčom settingsLangKey() (…description, …keywords), bez stavu.
 */
trait InSettingsHub
{
    /** Kľúč prekladu dlaždice, napr. „admin.settings_hub.tiles.company“. */
    abstract protected static function settingsLangKey(): string;

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function settingsDescription(): string
    {
        return __(static::settingsLangKey().'.description');
    }

    public static function settingsKeywords(): string
    {
        $key = static::settingsLangKey().'.keywords';

        return Lang::has($key) ? __($key) : '';
    }

    public static function settingsStatus(): ?SettingsStatus
    {
        return null;
    }

    /** Stránky nastavení majú vľavo podmenu všetkých nastavení (rovnaké skupiny ako rozcestník). */
    public function getSubNavigation(): array
    {
        return array_map(fn (array $group) => NavigationGroup::make($group['section']->label())->items(array_map(
            fn (array $tile) => NavigationItem::make($tile['label'])
                ->icon($tile['icon'])
                ->url($tile['url'])
                ->isActiveWhen(fn () => $tile['class'] === static::class || (method_exists(static::class, 'getResource') && $tile['class'] === static::getResource())),
            $group['tiles'],
        )), SettingsHub::navigationSections());
    }

    public static function getSubNavigationPosition(): SubNavigationPosition
    {
        return SubNavigationPosition::Start;
    }
}
