<?php

namespace App\Filament\Forms;

use App\Core\Content\ShopLocales;
use App\Filament\Concerns\FillsContentTranslations;
use Closure;
use Filament\Forms\Components\Field;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

/**
 * Preklady textov priamo vo formulári – pre záznamy, ktoré sa upravujú v okne (štítky, položky menu,
 * stavy dostupnosti…) a nemajú vlastnú stránku s prepínačom jazyka.
 *
 * Hlavné pole formulára ostáva v predvolenom jazyku obchodu. Sekcia „Preklady“ pridá to isté pole pre každý
 * ďalší zapnutý jazyk. Prázdny preklad = v danom jazyku sa zobrazí text v predvolenom jazyku.
 *
 * Použitie: TranslationFields::section(['name' => fn (string $name) => TextInput::make($name)->label('Názov')])
 */
final class TranslationFields
{
    /**
     * @param  array<string, Closure(string): Field>  $fields  preložiteľný stĺpec => vytvorenie poľa s daným menom
     */
    public static function section(array $fields): Section
    {
        $locales = app(ShopLocales::class);

        return Section::make(__('admin.translations.section'))
            ->description(__('admin.translations.section_help'))
            ->icon(Heroicon::OutlinedLanguage)
            ->collapsible()
            ->collapsed()
            ->compact()
            ->columnSpanFull()
            ->visible(fn () => $locales->isMultilingual())
            ->schema(fn () => array_values(array_map(
                fn (string $locale) => Fieldset::make($locales->label($locale))
                    ->columns(1)
                    ->schema(array_values(array_map(
                        fn (string $attribute) => self::field($fields[$attribute], $attribute, $locale),
                        array_keys($fields),
                    ))),
                self::otherLocales(),
            )));
    }

    /**
     * Preklady textov na stránke nastavení (trieda nastavení s HasTranslatedTexts). Polia sa ukladajú
     * spolu s nastaveniami do $translations; jazyky, ktoré nie sú zapnuté, zachová BaseSettingsPage.
     *
     * @param  array<string, Closure(string): Field>  $fields
     */
    public static function settings(array $fields): Section
    {
        $locales = app(ShopLocales::class);

        return Section::make(__('admin.translations.section'))
            ->description(__('admin.translations.section_help'))
            ->icon(Heroicon::OutlinedLanguage)
            ->collapsible()
            ->collapsed()
            ->compact()
            ->columnSpanFull()
            ->visible(fn () => $locales->isMultilingual())
            ->schema(fn () => array_values(array_map(
                fn (string $locale) => Fieldset::make($locales->label($locale))
                    ->columns(1)
                    ->schema(array_values(array_map(
                        fn (string $attribute) => $fields[$attribute]("translations.{$attribute}.{$locale}")
                            ->required(false)
                            ->placeholder(fn (Get $get) => filled($get($attribute)) ? (string) $get($attribute) : null),
                        array_keys($fields),
                    ))),
                self::otherLocales(),
            )));
    }

    /**
     * Preklady jedného krátkeho poľa priamo pod ním (napr. hodnota možnosti v opakovači), bez samostatnej sekcie.
     * Popis poľa dostane názov jazyka, napr. „Hodnota (English)“.
     *
     * @param  Closure(string): Field  $factory
     * @return list<Field>
     */
    public static function inline(string $attribute, Closure $factory): array
    {
        $locales = app(ShopLocales::class);

        return array_map(function (string $locale) use ($attribute, $factory, $locales): Field {
            $field = self::field($factory, $attribute, $locale);

            return $field->label($field->getLabel().' ('.$locales->label($locale).')');
        }, $locales->isMultilingual() ? self::otherLocales() : []);
    }

    /**
     * @return list<string>
     */
    public static function otherLocales(): array
    {
        $locales = app(ShopLocales::class);

        return array_values(array_filter($locales->enabled(), fn (string $locale) => $locale !== $locales->default()));
    }

    /** Meno poľa prekladu v okne, napr. „translation_name_cs“. */
    public static function fieldName(string $attribute, string $locale): string
    {
        return "translation_{$attribute}_{$locale}";
    }

    /**
     * @param  Closure(string): Field  $factory
     */
    private static function field(Closure $factory, string $attribute, string $locale): Field
    {
        // Ploché meno poľa: nedehydrované pole tak po sebe nenechá v dátach kľúč „translations“ (nie je to stĺpec).
        return $factory(self::fieldName($attribute, $locale))
            ->required(false)
            ->placeholder(fn (?Model $record) => $record && method_exists($record, 'getTranslation')
                ? strip_tags((string) $record->getTranslation($attribute, app(ShopLocales::class)->default(), false)) ?: null
                : null)
            ->afterStateHydrated(function (Field $component, ?Model $record) use ($attribute, $locale): void {
                $component->state($record && method_exists($record, 'getTranslation')
                    ? ($record->getTranslation($attribute, $locale, false) ?: null)
                    : null);
            })
            // Ukladá sa až po uložení záznamu (aj pri vytvorení nového).
            ->dehydrated(false)
            ->saveRelationshipsUsing(function (Model $record, mixed $state) use ($attribute, $locale): void {
                if (! method_exists($record, 'setTranslation')) {
                    return;
                }

                if (FillsContentTranslations::isBlankTranslation($state)) {
                    if (filled($record->getTranslation($attribute, $locale, false))) {
                        $record->forgetTranslation($attribute, $locale);
                        $record->save();
                    }

                    return;
                }

                if ($record->getTranslation($attribute, $locale, false) !== $state) {
                    $record->setTranslation($attribute, $locale, $state);
                    $record->save();
                }
            });
    }
}
