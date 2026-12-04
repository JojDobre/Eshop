<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // Trhy sú vypnuté, kým ich obchodník nezapne (obchod funguje ako doteraz).
        $this->migrator->add('general.markets_enabled', false);
    }
};
