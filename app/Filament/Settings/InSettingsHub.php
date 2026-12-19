<?php

namespace App\Filament\Settings;

use Illuminate\Support\Facades\Lang;

/**
 * Predvolené správanie dlaždice nastavení: bez vlastnej položky v menu, popis a kľúčové slová
 * z prekladov pod kľúčom settingsLangKey() (…description, …keywords), bez stavu.
 */
trait InSettingsHub
{
    use SettingsSubNavigation;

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
}
