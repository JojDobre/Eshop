<?php

namespace App\Filament;

use Illuminate\Support\Str;

/**
 * Prirodzený nadpis pre nový záznam („Nový produkt“, „Nová stránka“) namiesto všeobecného
 * „Vytvoriť :label“, ktorý v slovenčine a češtine nevie správne skloňovať.
 * Texty sú v lang/{jazyk}/admin.php pod kľúčom new_record.<model_v_snake_case>.
 */
final class NewRecordTitle
{
    public static function for(?string $modelClass): ?string
    {
        if (blank($modelClass)) {
            return null;
        }

        $key = 'admin.new_record.'.Str::snake(class_basename($modelClass));

        return trans()->has($key) ? __($key) : null;
    }

    /** Text tlačidla na pridanie záznamu v zozname („Pridať produkt“) podľa kľúča add_record. */
    public static function addLabel(?string $modelClass): ?string
    {
        if (blank($modelClass)) {
            return null;
        }

        $key = 'admin.add_record.'.Str::snake(class_basename($modelClass));

        return trans()->has($key) ? __($key) : self::for($modelClass);
    }
}
