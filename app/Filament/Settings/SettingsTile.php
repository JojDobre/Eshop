<?php

namespace App\Filament\Settings;

/**
 * Stránka alebo zdroj administrácie, ktorý sa zobrazí ako dlaždica na stránke Nastavenia
 * (namiesto samostatnej položky v menu).
 */
interface SettingsTile
{
    public static function settingsSection(): SettingsSection;

    /** Jedna veta o tom, čo sa na stránke nastavuje. */
    public static function settingsDescription(): string;

    /** Ďalšie slová pre vyhľadávanie v nastaveniach (napr. názvy polí). */
    public static function settingsKeywords(): string;

    /** Stav nastavenia na dlaždici; null = bez stavu. */
    public static function settingsStatus(): ?SettingsStatus;
}
