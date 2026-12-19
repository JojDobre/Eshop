<?php

namespace App\Filament\Resources\EmailTemplates\Pages;

use App\Core\Mail\EmailTemplates;
use App\Filament\Pages\Settings\ManageMailSettings;
use App\Filament\Resources\EmailTemplates\EmailTemplateResource;
use App\Filament\Settings\SettingsLinkAction;
use App\Filament\Settings\SettingsSubNavigation;
use Filament\Resources\Pages\ListRecords;

class ListEmailTemplates extends ListRecords
{
    use SettingsSubNavigation;

    protected static string $resource = EmailTemplateResource::class;

    public function mount(): void
    {
        // Záznamy pre e-maily, ktoré moduly zaregistrovali neskôr (napr. po zapnutí modulu).
        app(EmailTemplates::class)->syncRecords();

        parent::mount();
    }

    protected function getHeaderActions(): array
    {
        return [SettingsLinkAction::make(ManageMailSettings::class)];
    }
}
