<?php

namespace App\Filament\Resources\Markets\Pages;

use App\Core\Markets\Markets;
use App\Core\Markets\MarketSetup;
use App\Filament\Resources\Markets\MarketResource;
use App\Filament\Settings\SettingsSubNavigation;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

class ManageMarkets extends ManageRecords
{
    use SettingsSubNavigation;

    protected static string $resource = MarketResource::class;

    public function getSubheading(): ?string
    {
        return app(Markets::class)->enabled() ? __('admin.markets.on') : __('admin.markets.off');
    }

    protected function getHeaderActions(): array
    {
        $enabled = app(Markets::class)->enabled();

        return [
            Action::make('enable')
                ->label(__('admin.markets.enable'))
                ->icon(Heroicon::OutlinedPower)
                ->requiresConfirmation()
                ->modalDescription(__('admin.markets.enable_help'))
                ->visible(! $enabled)
                ->action(function (): void {
                    app(MarketSetup::class)->enable();
                    Notification::make()->success()->title(__('admin.markets.enabled_notice'))->send();
                }),
            Action::make('disable')
                ->label(__('admin.markets.disable'))
                ->color('gray')
                ->icon(Heroicon::OutlinedPower)
                ->requiresConfirmation()
                ->modalDescription(__('admin.markets.disable_help'))
                ->visible($enabled)
                ->action(function (): void {
                    app(MarketSetup::class)->disable();
                    Notification::make()->success()->title(__('admin.markets.disabled_notice'))->send();
                }),
            CreateAction::make()->visible($enabled),
        ];
    }
}
