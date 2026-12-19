<?php

namespace App\Filament\Resources\EmailTemplates\Pages;

use App\Core\Mail\EmailTemplates;
use App\Filament\Pages\Settings\ManageMailSettings;
use App\Filament\Resources\EmailTemplates\EmailTemplateResource;
use App\Filament\Settings\SettingsLinkAction;
use App\Filament\Settings\SettingsSubNavigation;
use App\Models\EmailTemplate;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;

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

    /** Podnadpis: koľko e-mailov obchod posiela a koľko z nich má upravený text. */
    public function getSubheading(): string|Htmlable|null
    {
        $templates = EmailTemplate::query()->get();
        $customized = $templates->filter(fn (EmailTemplate $record) => filled($record->getTranslation('body', $record->getLocale(), false))
            || filled($record->getTranslation('subject', $record->getLocale(), false)))->count();

        return trans_choice('admin.email_templates.summary', $templates->count(), ['count' => $templates->count()])
            .($customized > 0 ? ' · '.trans_choice('admin.email_templates.summary_customized', $customized, ['count' => $customized]) : '');
    }

    protected function getHeaderActions(): array
    {
        return [SettingsLinkAction::make(ManageMailSettings::class)];
    }
}
