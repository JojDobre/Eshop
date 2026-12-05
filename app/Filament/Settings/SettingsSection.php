<?php

namespace App\Filament\Settings;

/**
 * Skupiny dlaždíc na stránke Nastavenia (poradie je dané poradím prípadov).
 */
enum SettingsSection: string
{
    case Shop = 'shop';
    case Sales = 'sales';
    case Customers = 'customers';
    case Legal = 'legal';
    case Integrations = 'integrations';
    case Advanced = 'advanced';

    public function label(): string
    {
        return __('admin.settings_hub.sections.'.$this->value);
    }

    public function description(): string
    {
        return __('admin.settings_hub.sections.'.$this->value.'_help');
    }
}
