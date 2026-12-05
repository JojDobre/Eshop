<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // Preklady textov nastavení do ďalších jazykov obchodu: [pole => [jazyk => text]].
        foreach (['general', 'seo', 'invoices'] as $group) {
            if (! $this->migrator->exists($group.'.translations')) {
                $this->migrator->add($group.'.translations', []);
            }
        }
    }
};
