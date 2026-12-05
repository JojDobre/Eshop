<?php

namespace App\Filament\Settings;

/**
 * Krátky stav na dlaždici nastavení (napr. „nastavené“, „chýba IBAN“).
 */
final readonly class SettingsStatus
{
    /**
     * @param  'success'|'warning'|'gray'  $color
     */
    public function __construct(
        public string $label,
        public string $color = 'gray',
    ) {}

    public static function ok(?string $label = null): self
    {
        return new self($label ?? __('admin.settings_hub.status.ok'), 'success');
    }

    public static function missing(string $label): self
    {
        return new self($label, 'warning');
    }

    public static function off(?string $label = null): self
    {
        return new self($label ?? __('admin.settings_hub.status.off'), 'gray');
    }
}
