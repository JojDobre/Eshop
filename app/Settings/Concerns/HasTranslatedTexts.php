<?php

namespace App\Settings\Concerns;

/**
 * Preklady textov nastavení, ktoré vidí zákazník (slogan, šablóny SEO, pätička dokladov…).
 *
 * Hlavná hodnota poľa je v predvolenom jazyku obchodu, preklady sú v poli $translations:
 * [pole => [jazyk => text]]. Prázdny preklad = použije sa hlavná hodnota.
 */
trait HasTranslatedTexts
{
    /** Preklady: [pole => [jazyk => text]]. */
    public array $translations = [];

    /** Text poľa v danom jazyku (predvolene v aktuálnom jazyku stránky). */
    public function localized(string $field, ?string $locale = null): ?string
    {
        $locale ??= app()->getLocale();
        $value = $this->translations[$field][$locale] ?? null;

        return filled($value) ? (string) $value : $this->{$field};
    }
}
