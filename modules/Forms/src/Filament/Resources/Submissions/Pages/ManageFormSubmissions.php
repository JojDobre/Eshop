<?php

namespace Modules\Forms\Filament\Resources\Submissions\Pages;

use App\Filament\Concerns\HasSidePanel;
use App\Filament\Concerns\HasStatusTabs;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Modules\Forms\Filament\Resources\Forms\FormResource;
use Modules\Forms\Filament\Resources\Submissions\FormSubmissionResource;
use Modules\Forms\Models\Form;
use Modules\Forms\Models\FormSubmission;

class ManageFormSubmissions extends ManageRecords
{
    use HasSidePanel;
    use HasStatusTabs;

    protected static string $resource = FormSubmissionResource::class;

    protected function statusTabs(): array
    {
        return [
            'unread' => [__('forms::admin.unread'), fn (Builder $query) => $query->whereNull('read_at')],
            'read' => [__('forms::admin.read'), fn (Builder $query) => $query->whereNotNull('read_at')],
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('markAllRead')->label(__('forms::admin.mark_all_read'))->icon(Heroicon::OutlinedEnvelopeOpen)->color('gray')
                ->visible(fn () => FormSubmission::query()->unread()->exists())
                ->action(function (): void {
                    FormSubmission::query()->unread()->update(['read_at' => now()]);
                    Notification::make()->success()->title(__('forms::admin.marked_read'))->send();
                }),
            Action::make('forms')->label(__('forms::admin.plural'))->icon(Heroicon::OutlinedDocumentText)->color('gray')
                ->url(FormResource::getUrl('index')),
        ];
    }

    /** Podnadpis: počet správ, z koľkých formulárov a koľko je neprečítaných. */
    public function getSubheading(): ?string
    {
        $total = FormSubmission::query()->count();
        $forms = Form::query()->count();
        $unread = FormSubmission::query()->unread()->count();

        return collect([
            trim(trans_choice('forms::admin.submissions_summary', $total, ['count' => $total]).' '
                .($total > 0 && $forms > 0 ? trans_choice('forms::admin.submissions_from_forms', $forms, ['count' => $forms]) : '')),
            $unread > 0 ? trans_choice('forms::admin.summary_unread_short', $unread, ['count' => $unread]) : null,
        ])->filter()->implode(' · ');
    }

    protected function panelName(): string
    {
        return 'submission';
    }

    public function panelCanCreate(): bool
    {
        return false;
    }

    protected function panelLayoutClass(): string
    {
        return 'is-reading';
    }

    /** Správa na čítanie (ako v pošte), formulár sa neupravuje. */
    protected function panelSchema(Schema $schema): Schema
    {
        return $schema->components([View::make('forms::filament.submission-pane')]);
    }

    public function panelFooterView(): ?string
    {
        return 'forms::filament.submission-pane-foot';
    }

    /** Otvorením v paneli sa správa označí ako prečítaná. */
    public function editInPanel(string $key, bool $open = true): void
    {
        $this->openInPanel($key, $open);

        if ($open && ($submission = $this->panelRecord()) instanceof FormSubmission && $submission->read_at === null) {
            $submission->update(['read_at' => now()]);
        }
    }

    public function markPanelUnread(): void
    {
        $this->panelRecord()?->update(['read_at' => null]);
        Notification::make()->success()->title(__('forms::admin.marked_unread'))->send();
    }

    /** Rýchly filter formulára v lište (F-Odoslane). */
    public function toolbarFilter(): array
    {
        return [
            'name' => 'form_id',
            'label' => __('forms::admin.all_forms'),
            'all' => __('forms::admin.all_forms'),
            'options' => Form::query()->get()->mapWithKeys(fn (Form $form) => [$form->id => $form->name])->sort()->all(),
        ];
    }
}
