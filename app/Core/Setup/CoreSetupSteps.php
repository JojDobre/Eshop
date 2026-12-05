<?php

namespace App\Core\Setup;

use App\Settings\BrandingSettings;
use App\Settings\CompanySettings;
use App\Settings\MailSettings;

/**
 * Kroky spustenia obchodu, ktoré patria jadru: firemné údaje, logo a odosielanie e-mailov.
 */
class CoreSetupSteps
{
    public static function register(SetupChecklist $checklist): void
    {
        $settingsUrl = fn (string $path) => fn (): ?string => auth()->user()?->can('settings.manage') ? url('/admin/settings/'.$path) : null;

        $checklist->register(new SetupStep(
            key: 'company',
            label: fn () => __('admin.setup.steps.company'),
            help: fn () => __('admin.setup.steps.company_help'),
            isDone: function (): bool {
                $company = app(CompanySettings::class);

                return filled($company->company_name) && $company->hasAddress();
            },
            url: $settingsUrl('company'),
            sort: 10,
        ));

        $checklist->register(new SetupStep(
            key: 'branding',
            label: fn () => __('admin.setup.steps.branding'),
            help: fn () => __('admin.setup.steps.branding_help'),
            isDone: fn (): bool => filled(app(BrandingSettings::class)->logo),
            url: $settingsUrl('branding'),
            sort: 20,
        ));

        $checklist->register(new SetupStep(
            key: 'mail',
            label: fn () => __('admin.setup.steps.mail'),
            help: fn () => __('admin.setup.steps.mail_help'),
            isDone: function (): bool {
                $mail = app(MailSettings::class);

                return $mail->mailer !== 'log' && filled($mail->from_address);
            },
            url: $settingsUrl('mail'),
            sort: 60,
        ));
    }
}
