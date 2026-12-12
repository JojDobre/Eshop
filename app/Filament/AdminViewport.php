<?php

namespace App\Filament;

/**
 * Šírka obrazovky administrácie, ako ju poslal prehliadač v cookie (nastavuje ju skript
 * responzívnych tabuliek). Slúži iba na drobné rozdiely v zobrazení, napr. zoskupenie
 * produktov podľa skladu na telefóne.
 */
class AdminViewport
{
    public const COOKIE = 'admin_compact';

    public static function isPhone(): bool
    {
        return request()->cookie(self::COOKIE) === '1';
    }
}
