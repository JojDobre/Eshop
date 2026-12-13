<?php

namespace App\Filament\Settings;

use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Support\Icons\Heroicon;

/**
 * Tlačidlo s ozubeným kolieskom v hlavičke zoznamu, ktoré otvorí súvisiace nastavenia
 * (napr. Recenzie → Nastavenia recenzií). Skryje sa, ak stránka nie je dostupná.
 */
class SettingsLinkAction
{
    /**
     * @param  class-string  $page  Stránka alebo zdroj nastavení.
     */
    public static function make(string $page, ?string $label = null): Action
    {
        return Action::make('settings')
            ->label($label ?? __('admin.settings_hub.settings_link'))
            ->icon(Heroicon::OutlinedCog6Tooth)
            ->color('gray')
            // Na tablete iba ikona ozubeného kolesa (F-T-*).
            ->extraAttributes(['class' => 'admin-icon-tablet'])
            ->tooltip($label ?? __('admin.settings_hub.settings_link'))
            ->visible(fn (): bool => self::available($page))
            ->url(fn (): ?string => self::available($page) ? $page::getUrl() : null);
    }

    /**
     * @param  class-string  $page
     */
    public static function available(string $page): bool
    {
        if (! class_exists($page)) {
            return false;
        }

        $panel = Filament::getCurrentOrDefaultPanel();

        if (! in_array($page, [...$panel->getPages(), ...$panel->getResources()], true)) {
            return false;
        }

        return $page::canAccess();
    }
}
