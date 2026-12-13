<?php

namespace App\Filament\Forms;

use App\Core\Content\MachineTranslator;
use App\Core\Content\ShopLocales;
use App\Filament\Concerns\FillsContentTranslations;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Field;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Throwable;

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
    public static function section(array $fields, bool $collapsedRow = false): Section
    {
        $locales = app(ShopLocales::class);

        $section = Section::make(__('admin.translations.section'))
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

        // Zbalený riadok „Preklady“ v štýle F-Doplnky: popis s jazykmi alebo „Preloží sa po uložení“.
        if ($collapsedRow) {
            $translator = self::translator();

            return $section->compact(false)->contained(false)->extraAttributes(['class' => 'admin-acc'])
                ->description(fn (?Model $record) => $record === null && $translator !== null
                    ? __('admin.translations.collapsed_auto')
                    : self::otherLocalesLabel());
        }

        return $section;
    }

    /**
     * Preklady jedného poľa ako riadky „CZ [pole]“ pod nadpisom „Preklady“ s odkazom „Preložiť automaticky“
     * (bočný panel štítkov, stavov…). Odkaz je iba pri zapnutom a nastavenom Prekladači.
     *
     * @param  Closure(string): Field  $factory
     */
    public static function rows(string $attribute, Closure $factory, bool $collapsedBelowDesktop = false, bool $collapsed = false, ?string $heading = null): Section
    {
        $locales = app(ShopLocales::class);
        $translator = self::translator();

        $section = Section::make($heading ?? __('admin.translations.section'))
            ->contained(false)
            ->extraAttributes(['class' => 'admin-tr-rows'.($collapsedBelowDesktop ? ' admin-tr-rows-collapsible' : '')])
            ->columnSpanFull()
            ->visible(fn () => $locales->isMultilingual())
            ->headerActions([
                Action::make('autoTranslate_'.$attribute)
                    ->label(__('admin.translations.auto'))
                    ->link()
                    ->visible(fn () => $translator !== null)
                    ->action(fn (Get $get, Set $set) => self::fillTranslations($attribute, $get, $set, overwrite: true)),
            ])
            ->schema(fn () => array_map(
                fn (string $locale) => self::field($factory, $attribute, $locale)
                    ->label(strtoupper($locale))
                    ->inlineLabel()
                    // Prázdny preklad = zobrazí sa text v predvolenom jazyku; pred zadaním názvu nápoveda.
                    ->placeholder(fn (Get $get) => filled($get($attribute))
                        ? strip_tags((string) $get($attribute))
                        : __($translator !== null ? 'admin.translations.auto_placeholder' : 'admin.translations.empty_placeholder')),
                self::otherLocales(),
            ));

        // Zbalený riadok „Preklady“ na všetkých šírkach (F-Vyrobcovia): popis s jazykmi alebo „Preloží sa po uložení“.
        if ($collapsed) {
            return $section->extraAttributes(['class' => 'admin-tr-rows admin-acc'])
                ->collapsible()->collapsed()->icon(Heroicon::OutlinedLanguage)
                ->description(fn (?Model $record) => $record === null && $translator !== null
                    ? __('admin.translations.collapsed_auto')
                    : self::otherLocalesLabel());
        }

        // Tablet a mobil (napr. F-T-Stavy): zbalený riadok „Preklady“ s popisom a šípkou; na PC CSS riadky vždy ukáže.
        return $collapsedBelowDesktop
            ? $section->collapsible()->collapsed()->icon(Heroicon::OutlinedLanguage)
                ->description(__($translator !== null ? 'admin.translations.collapsed_auto' : 'admin.translations.empty_placeholder'))
            : $section;
    }

    /**
     * Po zadaní textu v predvolenom jazyku doplní prázdne preklady strojovým prekladom (ak je Prekladač nastavený).
     * Použitie: TextInput::make('name')->live(onBlur: true)->afterStateUpdated(TranslationFields::fillEmpty('name'))
     */
    public static function fillEmpty(string $attribute): Closure
    {
        return function (Get $get, Set $set) use ($attribute): void {
            if (self::translator() !== null && app(ShopLocales::class)->isMultilingual()) {
                self::fillTranslations($attribute, $get, $set, overwrite: false);
            }
        };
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

    /** Ostatné jazyky obchodu v jazyku administrácie („Čeština, angličtina“); bez rozšírenia intl názvy z konfigurácie. */
    public static function otherLocalesLabel(): string
    {
        $locales = app(ShopLocales::class);

        return Str::ucfirst(Str::lower(collect(self::otherLocales())
            ->map(fn (string $locale) => class_exists(\Locale::class)
                ? \Locale::getDisplayLanguage($locale, app()->getLocale())
                : $locales->label($locale))
            ->implode(', ')));
    }

    /** Strojový prekladač, ak je modul zapnutý a nastavený. */
    private static function translator(): ?MachineTranslator
    {
        if (! app()->bound(MachineTranslator::class)) {
            return null;
        }

        $translator = app(MachineTranslator::class);

        return $translator->isConfigured() ? $translator : null;
    }

    private static function fillTranslations(string $attribute, Get $get, Set $set, bool $overwrite): void
    {
        $source = trim(strip_tags((string) $get($attribute)));
        $translator = self::translator();

        if ($source === '' || $translator === null) {
            return;
        }

        $locales = app(ShopLocales::class);

        foreach (self::otherLocales() as $locale) {
            $name = self::fieldName($attribute, $locale);

            if (! $overwrite && filled($get($name))) {
                continue;
            }

            try {
                $set($name, $translator->translate([$source], $locales->default(), $locale)[0] ?? null);
            } catch (Throwable $e) {
                Notification::make()->title(__('admin.translations.translate_failed'))->body($e->getMessage())->danger()->send();

                return;
            }
        }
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
