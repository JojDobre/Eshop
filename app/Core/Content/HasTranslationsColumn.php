<?php

namespace App\Core\Content;

/**
 * Preklady textov uložené v stĺpci „translations“ ([pole => [jazyk => text]]) popri pôvodných textových stĺpcoch.
 *
 * Pre tabuľky, kde stĺpec musí ostať obyčajný text (napr. výdajné miesta kuriérov, podľa ktorých sa vyhľadáva).
 * Hlavný stĺpec je v predvolenom jazyku obchodu. Rozhranie metód je rovnaké ako pri preložiteľných modeloch
 * (getTranslation, setTranslation, forgetTranslation), takže fungujú aj spoločné polia prekladov v administrácii.
 *
 * Model musí mať v $casts 'translations' => 'array'.
 */
trait HasTranslationsColumn
{
    public function getTranslation(string $key, string $locale, bool $useFallbackLocale = true): string
    {
        if ($locale === self::defaultContentLocale()) {
            return (string) $this->getAttribute($key);
        }

        $value = $this->translations[$key][$locale] ?? null;

        if (filled($value)) {
            return (string) $value;
        }

        return $useFallbackLocale ? (string) $this->getAttribute($key) : '';
    }

    public function setTranslation(string $key, string $locale, mixed $value): static
    {
        if ($locale === self::defaultContentLocale()) {
            $this->setAttribute($key, $value);

            return $this;
        }

        $translations = (array) ($this->translations ?? []);
        $translations[$key][$locale] = $value;
        $this->translations = $translations;

        return $this;
    }

    public function forgetTranslation(string $key, string $locale): static
    {
        $translations = (array) ($this->translations ?? []);
        unset($translations[$key][$locale]);

        if (($translations[$key] ?? null) === []) {
            unset($translations[$key]);
        }

        $this->translations = $translations === [] ? null : $translations;

        return $this;
    }

    /** Text v jazyku stránky (alebo zadanom jazyku); chýbajúci preklad = text v predvolenom jazyku. */
    public function localized(string $key, ?string $locale = null): ?string
    {
        $value = $this->getTranslation($key, $locale ?? app()->getLocale());

        return $value === '' ? null : $value;
    }

    private static function defaultContentLocale(): string
    {
        try {
            return app(ShopLocales::class)->default();
        } catch (\Throwable) {
            return (string) config('app.locale');
        }
    }
}
