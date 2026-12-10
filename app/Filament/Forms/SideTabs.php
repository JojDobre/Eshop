<?php

namespace App\Filament\Forms;

use BackedEnum;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;

/**
 * Bočné záložky detailu (produkt, kategória): na počítači zvislý zoznam vľavo s popisom
 * a nadpismi skupín, na mobile vodorovný pás. Vybraná záložka sa pamätá v adrese.
 */
final class SideTabs
{
    /**
     * @param  array<string, Tab>  $tabs
     */
    public static function make(string $key, array $tabs): Tabs
    {
        return Tabs::make($key)
            ->key($key, isInheritable: false)
            ->vertical()
            ->contained(false)
            ->persistTabInQueryString('tab')
            ->extraAttributes(['class' => 'admin-side-tabs'])
            ->tabs($tabs);
    }

    /**
     * Záložka s ikonou, voliteľným popisom pod názvom a nadpisom skupiny nad ňou.
     */
    public static function tab(string $key, string $label, string|BackedEnum|Heroicon $icon, ?string $description = null, ?string $group = null): Tab
    {
        return Tab::make($label)
            ->key($key, isInheritable: false)
            ->icon($icon)
            ->extraAttributes(array_filter([
                'data-description' => $description,
                'data-group' => $group,
                'class' => $description ? 'has-description' : null,
            ]));
    }
}
