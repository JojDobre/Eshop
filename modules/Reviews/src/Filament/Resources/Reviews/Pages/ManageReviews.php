<?php

namespace Modules\Reviews\Filament\Resources\Reviews\Pages;

use App\Filament\Concerns\HasSidePanel;
use App\Filament\Concerns\HasStatusTabs;
use App\Filament\Settings\SettingsLinkAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Modules\Reviews\Filament\Pages\ManageReviewSettings;
use Modules\Reviews\Filament\Resources\Reviews\ReviewResource;
use Modules\Reviews\Filament\ReviewTable;
use Modules\Reviews\Models\Review;

class ManageReviews extends ManageRecords
{
    use HasSidePanel;
    use HasStatusTabs;

    /** Úplná úprava hodnotenia (autor, hviezdičky, text) namiesto detailu s odpoveďou. */
    public bool $panelFullEdit = false;

    protected static string $resource = ReviewResource::class;

    protected function statusTabs(): array
    {
        return self::columnTabs('status', [Review::PENDING, Review::APPROVED, Review::REJECTED], fn (string $status) => __('reviews::admin.statuses.'.$status));
    }

    /** Prehľad: priemer schválených hodnotení, ich počet a koľko čaká na schválenie. */
    public function getSubheading(): ?string
    {
        $approved = Review::query()->where('status', Review::APPROVED);
        $count = (clone $approved)->count();
        $pending = Review::query()->where('status', Review::PENDING)->count();

        return collect([
            $count > 0 ? __('reviews::admin.summary_average', ['avg' => number_format((float) (clone $approved)->avg('rating'), 1, ',', '')]) : null,
            trans_choice('reviews::admin.summary_count', $count, ['count' => $count]),
            $pending > 0 ? __('reviews::admin.summary_pending', ['count' => $pending]) : null,
        ])->filter()->implode(' · ');
    }

    protected function getHeaderActions(): array
    {
        return [SettingsLinkAction::make(ManageReviewSettings::class)];
    }

    protected function panelName(): string
    {
        return 'review';
    }

    public function panelCanCreate(): bool
    {
        return false;
    }

    /** Detail hodnotenia s odpoveďou obchodu; ceruzka prepne na úplnú úpravu. */
    protected function panelSchema(Schema $schema): Schema
    {
        $t = fn (string $key) => __('reviews::admin.'.$key);

        if ($this->panelFullEdit) {
            return $schema->columns(2)->components(ReviewTable::form());
        }

        return $schema->components([
            View::make('reviews::admin.review-panel'),
            Textarea::make('reply')->label($t('reply'))->placeholder($t('reply_help'))->rows(3)->maxLength(3000),
        ]);
    }

    public function panelHeading(): string|Htmlable
    {
        $record = $this->panelRecord();

        if ($record === null || $this->panelFullEdit) {
            return __($record ? 'admin.side_panel.review.full_edit' : 'admin.side_panel.review.add');
        }

        $tone = match ($record->status) {
            Review::APPROVED => 'success', Review::REJECTED => 'gray', default => 'warning'
        };

        return new HtmlString(e(__('admin.side_panel.review.edit')).' <span class="admin-pill is-'.$tone.'">'.e(__('reviews::admin.statuses.'.$record->status)).'</span>');
    }

    public function panelHeaderView(): ?string
    {
        return $this->panelFullEdit ? null : 'reviews::admin.review-panel-head';
    }

    public function panelFooterView(): ?string
    {
        return $this->panelFullEdit ? null : 'reviews::admin.review-panel-foot';
    }

    public function editInPanel(string $key, bool $open = true): void
    {
        if ($key !== $this->panelKey) {
            $this->panelFullEdit = false;
        }

        $this->openInPanel($key, $open);
    }

    public function toggleFullEdit(): void
    {
        $this->panelFullEdit = ! $this->panelFullEdit;
        $this->openInPanel((string) $this->panelKey, $this->panelOpen);
    }

    /** Uloží odpoveď a nastaví stav (Zverejniť / Zamietnuť). */
    public function setReviewStatus(string $status): void
    {
        $record = $this->panelRecord();

        if ($record === null || ! in_array($status, [Review::APPROVED, Review::REJECTED], true)) {
            return;
        }

        $this->panelPersist($record, [...$this->panelUpdateData($this->panelForm->getState(), $record), 'status' => $status]);
        Notification::make()->success()->title(__('admin.side_panel.saved'))->send();
        $this->openInPanel((string) $record->getKey(), $this->panelOpen);
    }

    /** Pri zmene odpovede sa uloží čas odpovede (ako v okne úpravy). */
    protected function panelUpdateData(array $data, Model $record): array
    {
        if (array_key_exists('reply', $data)) {
            $data['replied_at'] = filled($data['reply']) && $data['reply'] !== $record->reply ? now() : $record->replied_at;
        }

        return $data;
    }
}
