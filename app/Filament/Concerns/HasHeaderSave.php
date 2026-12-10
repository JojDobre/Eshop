<?php

namespace App\Filament\Concerns;

use Filament\Actions\Action;

/**
 * Tlačidlo „Uložiť zmeny“ v hlavičke detailu (podľa návrhu). Spodný panel s uložením
 * ostáva na menších obrazovkách, na počítači ho nahradí toto tlačidlo.
 */
trait HasHeaderSave
{
    protected function headerSaveAction(): Action
    {
        return Action::make('headerSave')
            ->label(__('filament-panels::resources/pages/edit-record.form.actions.save.label'))
            ->extraAttributes(['class' => 'admin-header-save'])
            ->action(fn () => $this->save());
    }
}
