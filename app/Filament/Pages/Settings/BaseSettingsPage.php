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

    /** Navigácia späť na prehľad nastavení. */
    public function getBreadcrumbs(): array
    {
        return [SettingsHub::getUrl() => SettingsHub::getNavigationLabel(), $this->getTitle()];
    }
}
