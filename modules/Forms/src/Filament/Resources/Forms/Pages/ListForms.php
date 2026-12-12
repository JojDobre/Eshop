<?php

namespace Modules\Forms\Filament\Resources\Forms\Pages;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Modules\Forms\Filament\Resources\Forms\FormResource;
use Modules\Forms\Filament\Resources\Submissions\FormSubmissionResource;
use Modules\Forms\Models\Form;
use Modules\Forms\Models\FormSubmission;
use Modules\Pages\Filament\Resources\Pages\PageResource;
use Modules\Pages\Models\Page;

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

    /** Pod tabuľkou riadok s radou, ako formulár zobraziť v obchode (s odkazom na stránku Kontakt). */
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            $this->getTabsContentComponent(),
            RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_BEFORE),
            EmbeddedTable::make(),
            RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_AFTER),
            View::make('forms::filament.forms-info')->viewData(fn () => ['contactUrl' => $this->contactPageUrl()]),
        ]);
    }

    /** Úprava stránky Kontakt, ak je modul Stránky zapnutý a stránka existuje. */
    private function contactPageUrl(): ?string
    {
        if (! class_exists(Page::class) || ! class_exists(PageResource::class)) {
            return null;
        }

        $page = rescue(fn () => Page::query()->where('role', Page::ROLE_CONTACT)->first(), null, false);

        return $page ? PageResource::getUrl('edit', ['record' => $page]) : null;
    }
}
