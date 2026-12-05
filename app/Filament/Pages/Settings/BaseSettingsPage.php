<?php

namespace App\Filament\Pages\Settings;

use App\Filament\AdminGroup;
use App\Filament\Settings\InSettingsHub;
use App\Filament\Settings\SettingsTile;
use Filament\Pages\SettingsPage;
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
