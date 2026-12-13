<?php

namespace App\Filament\Forms;

use App\Core\Content\ShopLocales;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\View;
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
    public static function make(string $key, array $tabs, bool $compact = false): Tabs
    {
        // Kompaktné záložky bez popisov (F-Produkt): na tablete vodorovný pás, na mobile prehľad sekcií.
        return Tabs::make($key)
            ->key($key, isInheritable: false)
            ->vertical()
            ->contained(false)
            ->persistTabInQueryString('tab')
            ->extraAttributes(['class' => 'admin-side-tabs'.($compact ? ' admin-side-tabs-compact' : '')])
            ->tabs($tabs);
    }

    /**
     * Záložka s ikonou, voliteľným popisom pod názvom, nadpisom skupiny nad ňou a krátkym názvom na mobil.
     */
    public static function tab(string $key, string $label, string|BackedEnum|Heroicon $icon, ?string $description = null, ?string $group = null, ?string $short = null): Tab
    {
        return Tab::make($label)
            ->key($key, isInheritable: false)
            ->icon($icon)
            ->extraAttributes(array_filter([
                'data-description' => $description,
                'data-group' => $group,
                // Krátky názov pre segmentové záložky na mobile (F-M-Kategoria: „SEO“).
                'data-short' => $short,
                'class' => $description ? 'has-description' : null,
            ]));
    }

    /**
     * Záložka „Preklady“ (F-Kategoria, F-Produkt): jazyky obchodu so stavom prekladu a tlačidlom na úpravu
     * v danom jazyku. Oranžová bodka = niektorému jazyku chýba preklad. Stránka používa FillsContentTranslations.
     */
    public static function translationsTab(?string $group = null, bool $described = true): Tab
    {
        // Produkt má kompaktné záložky bez popisu (F-Produkt), kategória s popisom (F-Kategoria).
        $description = $described ? TranslationFields::otherLocalesLabel() : null;

        return self::tab('translations', __('admin.translations.section'), Heroicon::OutlinedLanguage, $description, $group)
            ->visible(fn () => app(ShopLocales::class)->isMultilingual())
            ->extraAttributes(fn ($livewire) => array_filter([
                'data-description' => $description,
                'data-group' => $group,
                'class' => ($description ? 'has-description' : '').(method_exists($livewire, 'translationTabState')
                    && collect($livewire->translationTabState())->contains('missing', true) ? ' has-dot' : ''),
            ]))
            ->schema([View::make('filament.forms.translations-tab')]);
    }

    /**
     * Červený odkaz „Odstrániť …“ pod bočnými záložkami (F-Kategoria, F-Produkt). Na počítači sa umiestni
     * pod zoznam záložiek, na užšej obrazovke je na konci formulára.
     */
    public static function deleteLink(Action $action): Actions
    {
        return Actions::make([$action->link()->color('danger')->icon(Heroicon::OutlinedTrash)])
            ->extraAttributes([
                'class' => 'admin-side-tabs-delete',
                'x-data' => '',
                // Umiestnenie pod zoznam záložiek (výška zoznamu sa mení podľa skupín a odznakov).
                'x-init' => "const grid = \$el.closest('.fi-grid'), nav = grid?.querySelector('.admin-side-tabs > .fi-tabs'); if (nav) { const place = () => \$el.style.setProperty('--admin-delete-top', (nav.getBoundingClientRect().bottom - grid.getBoundingClientRect().top + 16) + 'px'); place(); new ResizeObserver(place).observe(nav); }",
            ]);
    }
}
