<?php

namespace App\Filament\Tables;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;

/**
 * Tlačidlo „Nastavenia ⌄“ v hlavičke zoznamu s ponukou rozdelenou do sekcií (napr. Produkty: import, export;
 * Zoznam: zobrazené stĺpce, nastavenia katalógu), ako vo finálnom návrhu.
 */
class ListSettingsMenu
{
    /**
     * @param  array<string, list<Action>>  $sections  Nadpis sekcie => akcie; prázdne sekcie sa vynechajú.
     */
    public static function make(array $sections, ?Width $width = null): ActionGroup
    {
        $sections = array_filter($sections, fn (array $actions) => $actions !== []);
        $style = collect(array_keys($sections))->values()
            ->map(fn (string $heading, int $index) => '--admin-menu-h'.($index + 1).": '".e(addcslashes($heading, "'\\"))."'")
            ->implode('; ');

        return ActionGroup::make(array_map(
            fn (array $actions) => ActionGroup::make($actions)->dropdown(false),
            array_values($sections),
        ))
            ->label(__('admin.settings_hub.settings_link'))
            ->icon(Heroicon::OutlinedCog6Tooth)
            ->button()
            ->color('gray')
            ->dropdownPlacement('bottom-end')
            // Širšia ponuka pre dlhšie položky (napr. „Schvaľovanie a overené nákupy“).
            ->when($width !== null, fn (ActionGroup $group) => $group->dropdownWidth($width))
            // Bez presunu do <body>: nadpisy sekcií sa dedia z premenných na obale ponuky.
            ->dropdownTeleport(false)
            ->extraAttributes(['class' => 'admin-menu-btn'])
            ->extraDropdownAttributes(['class' => 'admin-list-menu', 'style' => $style]);
    }

    /** Položka „Zobrazené stĺpce“: otvorí okno výberu stĺpcov tabuľky na stránke. */
    public static function columns(): Action
    {
        return Action::make('listColumns')
            ->label(__('admin.list.columns'))
            ->icon(Heroicon::OutlinedViewColumns)
            ->alpineClickHandler("document.querySelector('.fi-modal-trigger:has(+ .fi-ta-col-manager-modal)')?.click()");
    }
}
