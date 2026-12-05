<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // Preklady textu o overovaní recenzií do ďalších jazykov obchodu.
        if (! $this->migrator->exists('reviews.translations')) {
            $this->migrator->add('reviews.translations', []);
        }
    }
};
