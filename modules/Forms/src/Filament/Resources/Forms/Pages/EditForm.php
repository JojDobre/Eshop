<?php

namespace Modules\Forms\Filament\Resources\Forms\Pages;

use App\Filament\Concerns\FillsContentTranslations;
use App\Filament\Concerns\HasHeaderSave;
use App\Filament\Pages\RecordHeading;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Modules\Forms\Filament\Resources\Forms\FormResource;
use Modules\Forms\Filament\Resources\Submissions\FormSubmissionResource;
use Modules\Forms\Models\Form;

class EditForm extends EditRecord
{
    use FillsContentTranslations, HasHeaderSave;

    protected static string $resource = FormResource::class;

    /** Hlavička: názov, stav, počet polí a odkaz na odoslané správy. */
    public function getHeading(): string|Htmlable
    {
        /** @var Form $form */
        $form = $this->getRecord();
        $fields = FormResource::fieldCount($form);
        $total = $form->submissions()->count();
        $unread = $form->submissions()->unread()->count();

        return RecordHeading::make($form->name, [
            ['text' => __('forms::admin.'.($form->is_active ? 'active' : 'inactive')), 'tone' => $form->is_active ? 'success' : 'muted'],
            trans_choice('forms::admin.fields_count', $fields, ['count' => $fields]),
            $total > 0 ? [
                'text' => trans_choice('forms::admin.messages_count', $total, ['count' => $total])
                    .($unread > 0 ? ' · '.trans_choice('forms::admin.new_count', $unread, ['count' => $unread]) : ''),
                'icon' => 'heroicon-o-inbox',
                'url' => FormSubmissionResource::getUrl('index', ['filters' => ['form_id' => ['value' => $form->id]]]),
            ] : null,
        ], icon: 'heroicon-o-document-text');
    }

    protected function getHeaderActions(): array
    {
        return [
            ...$this->localeSwitcherActions(),
            ActionGroup::make([DeleteAction::make()])->color('gray')->button()->hiddenLabel()->icon(Heroicon::OutlinedEllipsisHorizontal),
            $this->headerSaveAction(),
        ];
    }
}
