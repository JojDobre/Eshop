<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // Uvítacie okno s kódom na prvý nákup pre nových návštevníkov.
        $this->migrator->add('marketing.welcome_enabled', false);
        $this->migrator->add('marketing.welcome_coupon', null);
        $this->migrator->add('marketing.welcome_delay', 3);
        // Texty podľa jazyka: [jazyk => [title, text]]; prázdne = predvolené texty.
        $this->migrator->add('marketing.welcome_texts', []);
    }
};
