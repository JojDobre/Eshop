<?php

namespace App\Filament\Concerns;

use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Component;

/**
 * Tlačidlo „Uložiť zmeny“ v hlavičke detailu (podľa návrhu). Spodný panel s uložením
 * ostáva na menších obrazovkách, na počítači ho nahradí toto tlačidlo.
 */
trait HasHeaderSave
{
    protected function headerSaveAction(): Action
    {
        // Stránka vytvorenia záznamu ukladá metódou create(), úprava metódou save().
        $creating = $this instanceof CreateRecord;

        return Action::make('headerSave')
            ->label(__($creating
                ? 'filament-panels::resources/pages/create-record.form.actions.create.label'
                : 'admin.save_changes'))
            ->extraAttributes(['class' => 'admin-header-save'])
            ->action(fn () => $creating ? $this->create() : $this->save());
    }

    /** Spodné tlačidlo úpravy má rovnaký názov ako v hlavičke (na mobile je plávajúce – F-M-Kategoria). */
    protected function getSaveFormAction(): Action
    {
        return parent::getSaveFormAction()->label(__('admin.save_changes'));
    }

    /** Spodné tlačidlá formulára dostanú triedu, aby ich theme.css na počítači skryl (nahrádza ich hlavička). */
    public function getFormActionsContentComponent(): Component
    {
        return parent::getFormActionsContentComponent()->extraAttributes(['class' => 'admin-form-actions'], merge: true);
    }
}
