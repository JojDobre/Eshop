<?php

namespace Modules\Forms\Filament\Resources\Forms\Pages;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Modules\Forms\Filament\Resources\Forms\FormResource;
use Modules\Forms\Filament\Resources\Submissions\FormSubmissionResource;
use Modules\Forms\Models\Form;
use Modules\Forms\Models\FormSubmission;

class ListForms extends ListRecords
{
    protected static string $resource = FormResource::class;

    protected function getHeaderActions(): array
    {
        $unread = FormSubmission::query()->unread()->count();

        return [
            Action::make('submissions')->label(__('forms::admin.submissions_nav'))->icon(Heroicon::OutlinedInbox)->color('gray')
                ->badge($unread > 0 ? $unread : null)
                ->url(FormSubmissionResource::getUrl('index')),
            CreateAction::make()->label(__('forms::admin.add')),
        ];
    }

    /** Podnadpis: počet formulárov, nové správy a ako formulár vložiť na stránku. */
    public function getSubheading(): ?string
    {
        $forms = Form::query()->count();
        $unread = FormSubmission::query()->unread()->count();

        return collect([
            trans_choice('forms::admin.summary', $forms, ['count' => $forms]),
            $unread > 0 ? trans_choice('forms::admin.summary_unread', $unread, ['count' => $unread]) : null,
            __('forms::admin.summary_hint'),
        ])->filter()->implode(' · ');
    }
}
