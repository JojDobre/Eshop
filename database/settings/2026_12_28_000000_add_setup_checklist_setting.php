<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // Kontrolný zoznam „Spustenie obchodu“ na nástenke sa zobrazuje, kým ho obchodník neskryje alebo nedokončí.
        $this->migrator->add('general.setup_checklist_dismissed', false);
    }
};
