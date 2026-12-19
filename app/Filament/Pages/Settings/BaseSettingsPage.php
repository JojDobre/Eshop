<?php

namespace App\Filament\Pages\Settings;

use App\Filament\AdminGroup;
use App\Filament\Settings\InSettingsHub;
use App\Filament\Settings\SettingsTile;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;

/**
 * Spoločný základ stránok nastavení: dlaždica na stránke Nastavenia (nie samostatná položka menu) a oprávnenie.
 */
abstract class BaseSettingsPage extends SettingsPage implements SettingsTile
{
    use InSettingsHub;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminGroup::Settings;
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('settings.manage') ?? false;
    }

    /** Sekcie nastavení sú pod sebou na celú šírku (ako Všeobecné), nie v dvoch stĺpcoch vedľa seba. */
    public function defaultForm(Schema $schema): Schema
    {
        return parent::defaultForm($schema)->columns(1);
    }

    /** Spoločná trieda stránok nastavení (prepínače vpravo ako v návrhu). */
    public function getPageClasses(): array
    {
        return [...parent::getPageClasses(), 'admin-settings-page'];
    }

    /** Modrý informačný pruh nad sekciami (vysvetlenie, ako nastavenie funguje). */
    protected static function infoNotice(string $text): View
    {
        return View::make('filament.notice')->columnSpanFull()
            ->viewData(['tone' => 'info', 'icon' => Heroicon::OutlinedInformationCircle, 'text' => $text]);
    }

    /** Pod nadpisom je popis z dlaždice rozcestníka. */
    public function getSubheading(): string|Htmlable|null
    {
        return static::settingsDescription();
    }

    /**
     * Preklady textov nastavení: prázdne sa vynechajú a preklady jazykov, ktoré formulár nezobrazuje
     * (vypnutý jazyk), ostanú zachované.
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (! array_key_exists('translations', $data)) {
            return $data;
        }

        $current = (array) (app(static::getSettings())->translations ?? []);

        foreach ((array) $data['translations'] as $field => $values) {
            foreach ((array) $values as $locale => $value) {
                if (filled($value)) {
                    $current[$field][$locale] = $value;
                } else {
                    unset($current[$field][$locale]);
                }
            }

            if (($current[$field] ?? null) === []) {
                unset($current[$field]);
            }
        }

        $data['translations'] = $current;

        return $data;
    }

    /** Navigácia späť na prehľad nastavení. */
    public function getBreadcrumbs(): array
    {
        return [SettingsHub::getUrl() => SettingsHub::getNavigationLabel(), $this->getTitle()];
    }
}
