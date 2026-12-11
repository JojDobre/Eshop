<?php

namespace Modules\Pages\Filament\Resources\Pages\Pages;

use App\Filament\Concerns\FillsContentTranslations;
use App\Filament\Concerns\HasHeaderSave;
use App\Filament\Pages\RecordHeading;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Modules\Pages\Filament\Resources\Pages\PageResource;
use Modules\Pages\Models\Page;

class EditPage extends EditRecord
{
    use FillsContentTranslations, HasHeaderSave;

    protected static string $resource = PageResource::class;

    /** Hlavička: ikona, názov a pod ním viditeľnosť, účel, poradie v päte a upozornenia. */
    public function getHeading(): string|Htmlable
    {
        /** @var Page $page */
        $page = $this->getRecord();
        $warnings = count(PageResource::warnings($page));
        $t = fn (string $key, array $replace = []) => __('pages::admin.'.$key, $replace);

        return RecordHeading::make($page->name, [
            ['text' => $t($page->is_visible ? 'visible' : 'hidden'), 'tone' => $page->is_visible ? 'success' : 'muted'],
            $page->role ? ['text' => $t('heading_role', ['role' => $t('roles.'.$page->role)]), 'icon' => 'heroicon-o-shield-check'] : null,
            $page->show_in_footer ? $t('heading_footer', ['position' => $page->position]) : null,
            $warnings > 0 ? ['text' => trans_choice('admin.list.warnings_count', $warnings, ['count' => $warnings]), 'tone' => 'warning', 'icon' => 'heroicon-o-exclamation-triangle'] : null,
        ], icon: 'heroicon-o-document-text');
    }

    protected function getHeaderActions(): array
    {
        /** @var Page $page */
        $page = $this->getRecord();

        return [
            ...$this->localeSwitcherActions(),
            Action::make('view')->label(__('pages::admin.view'))->link()
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                ->url(fn () => $page->url(), shouldOpenInNewTab: true)
                ->visible(fn () => $page->is_visible),
            ActionGroup::make([DeleteAction::make()])->color('gray')->button()->hiddenLabel()->icon(Heroicon::OutlinedEllipsisHorizontal),
            $this->headerSaveAction(),
        ];
    }
}
