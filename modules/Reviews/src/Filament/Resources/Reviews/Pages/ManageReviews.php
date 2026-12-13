<?php

namespace Modules\Reviews\Filament\Resources\Reviews\Pages;

use App\Filament\Concerns\HasSidePanel;
use App\Filament\Concerns\HasStatusTabs;
use App\Filament\Settings\SettingsLinkAction;
use App\Filament\Tables\HasListSort;
use App\Filament\Tables\ListSettingsMenu;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Js;
use Modules\Reviews\Filament\Pages\ManageReviewSettings;
use Modules\Reviews\Filament\Resources\Reviews\ReviewResource;
use Modules\Reviews\Filament\ReviewTable;
use Modules\Reviews\Models\Review;
use Modules\Transfer\Filament\Pages\DataExport;

class ManageReviews extends ManageRecords
{
    use HasListSort;
    use HasSidePanel;
    use HasStatusTabs {
        getTabs as statusTabsWithAll;
    }

    /** Úplná úprava hodnotenia (autor, hviezdičky, text) namiesto detailu s odpoveďou. */
    public bool $panelFullEdit = false;

    protected static string $resource = ReviewResource::class;

    /** Mobil: súhrn nad nadpisom, bez tlačidla Filtre (F-M-Hodnotenia). */
    public function getPageClasses(): array
    {
        return [...parent::getPageClasses(), 'admin-mhead-top', 'admin-mobile-nofilters'];
    }

    protected function statusTabs(): array
    {
        return self::columnTabs('status', [Review::PENDING, Review::APPROVED, Review::REJECTED],
            fn (string $status) => $status === Review::PENDING ? __('reviews::admin.tab_pending') : __('reviews::admin.statuses.'.$status));
    }

    /** Záložka „Čakajú“ má počet oranžovo (F-Hodnotenia). */
    public function getTabs(): array
    {
        $tabs = $this->statusTabsWithAll();

        if (isset($tabs[Review::PENDING])) {
            $tabs[Review::PENDING]->badgeColor('warning')->extraAttributes(['class' => 'admin-tab-order-1']);
        }

        // Na mobile je „Všetky“ až posledná (F-M-Hodnotenia).
        $tabs['all']?->extraAttributes(['class' => 'admin-tab-last']);

        return $tabs;
    }

    /** Triedenie tlačidlom v lište zoznamu; prvé je predvolené. */
    public static function listSorts(): array
    {
        return [
            'newest' => ['label' => __('admin.list.sort.newest'), 'column' => 'created_at', 'direction' => 'desc'],
            'oldest' => ['label' => __('admin.list.sort.oldest'), 'column' => 'created_at', 'direction' => 'asc'],
            'best' => ['label' => __('reviews::admin.sort_best'), 'column' => 'rating', 'direction' => 'desc'],
            'worst' => ['label' => __('reviews::admin.sort_worst'), 'column' => 'rating', 'direction' => 'asc'],
        ];
    }

    /** „Priemer 4,6 z 5 · 128 hodnotení · 4 čakajú na schválenie“; na mobile „Priemer 4,6 · 128 hodnotení“ (F-Hodnotenia). */
    public function getSubheading(): string|Htmlable|null
    {
        $approved = Review::query()->where('status', Review::APPROVED);
        $total = Review::query()->count();
        $pending = Review::query()->where('status', Review::PENDING)->count();
        $avg = (clone $approved)->exists() ? number_format((float) (clone $approved)->avg('rating'), 1, ',', '') : null;

        $parts = array_filter([
            $avg !== null ? '<span class="admin-mobile-hidden">'.e(__('reviews::admin.summary_average', ['avg' => $avg])).'</span>'
                .'<span class="admin-mobile-only">'.e(__('reviews::admin.summary_average_short', ['avg' => $avg])).'</span>' : null,
            e(trans_choice('reviews::admin.summary_total', $total, ['count' => $total])),
            $pending > 0 ? '<span class="admin-mobile-hidden">'.e(trans_choice('reviews::admin.summary_pending', $pending, ['count' => $pending])).'</span>' : null,
        ]);

        // Oddeľovač pred skrytou časťou sa na mobile skryje spolu s ňou.
        $html = '';
        foreach (array_values($parts) as $i => $part) {
            $hiddenOnMobile = str_starts_with($part, '<span class="admin-mobile-hidden">');
            $html .= ($i > 0 ? ($hiddenOnMobile ? '<span class="admin-mobile-hidden"> · </span>' : ' · ') : '').$part;
        }

        return new HtmlString($html);
    }

    protected function getHeaderActions(): array
    {
        $t = fn (string $key) => __('reviews::admin.'.$key);
        $settings = SettingsLinkAction::available(ManageReviewSettings::class);

        // „Nastavenia ⌄“: schvaľovanie, žiadosť o hodnotenie e-mailom a export (F-Hodnotenia).
        return [ListSettingsMenu::make([
            $t('menu_section') => [
                ...($settings ? [
                    Action::make('approvalSettings')->label($t('menu_approval'))->icon('heroicon-o-shield-check')->url(ManageReviewSettings::getUrl()),
                    Action::make('requestSettings')->label($t('menu_request'))->icon('heroicon-o-envelope')->url(ManageReviewSettings::getUrl()),
                ] : []),
                ...(class_exists(DataExport::class) && SettingsLinkAction::available(DataExport::class) ? [
                    Action::make('export')->label($t('menu_export'))->icon('heroicon-o-arrow-down-tray')->url(DataExport::getUrl()),
                ] : []),
            ],
        ], Width::ExtraSmall)];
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
            // „↩ Odpoveď obchodu“ s ikonou a krátkou nápovedou v poli (F-Hodnotenia).
            Textarea::make('reply')->placeholder($t('reply_placeholder'))->rows(2)->maxLength(3000)
                ->label(new HtmlString('<span class="admin-review-reply-label">'.\Filament\Support\generate_icon_html(Heroicon::OutlinedArrowUturnLeft)?->toHtml().e($t('reply')).'</span>'))
                ->extraFieldWrapperAttributes(['class' => 'admin-review-reply'])
                // Na mobile kratšia výzva (F-M-Hodnotenie).
                ->extraInputAttributes(['x-data' => '', 'x-bind:placeholder' => 'window.matchMedia(\'(max-width: 47.99rem)\').matches ? '.Js::from($t('reply_placeholder_short')).' : '.Js::from($t('reply_placeholder'))]),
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
