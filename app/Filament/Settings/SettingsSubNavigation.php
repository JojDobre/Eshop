<?php

namespace App\Filament\Settings;

use App\Filament\Pages\Settings\SettingsHub;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Enums\SubNavigationPosition;

/**
 * Podmenu všetkých nastavení vľavo (rovnaké skupiny ako rozcestník). Používajú ho stránky nastavení
 * aj zoznamy nastavení (Trhy, Sadzby DPH, Doprava…), aby mali všetky rovnaký rozklad.
 */
trait SettingsSubNavigation
{
    public function getSubNavigation(): array
    {
        $current = method_exists(static::class, 'getResource') ? static::getResource() : static::class;

        return array_map(fn (array $group) => NavigationGroup::make($group['section']->label())->items(array_map(
            fn (array $tile) => NavigationItem::make($tile['label'])
                ->icon($tile['icon'])
                ->url($tile['url'])
                ->isActiveWhen(fn () => $tile['class'] === static::class || $tile['class'] === $current),
            $group['tiles'],
        )), SettingsHub::navigationSections());
    }

    public static function getSubNavigationPosition(): SubNavigationPosition
    {
        return SubNavigationPosition::Start;
    }
}
