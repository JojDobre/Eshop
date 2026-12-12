<?php

namespace App\Filament\Resources\SavedBlocks\Pages;

use App\Filament\Concerns\FillsContentTranslations;
use App\Filament\Concerns\HasHeaderSave;
use App\Filament\Pages\RecordHeading;
use App\Filament\Resources\SavedBlocks\SavedBlockResource;
use App\Models\SavedBlock;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

class EditSavedBlock extends EditRecord
{
    use FillsContentTranslations, HasHeaderSave;

    protected static string $resource = SavedBlockResource::class;

    /** Hlavička: ikona, názov a pod ním počet blokov, kde je sekcia vložená a kedy bola upravená. */
    public function getHeading(): string|Htmlable
    {
        /** @var SavedBlock $block */
        $block = $this->getRecord();
        $blocks = count($block->blockList());
        $usages = SavedBlockResource::usageCount($block);

        return RecordHeading::make($block->name, [
            __('admin.saved_blocks.label'),
            trans_choice('admin.saved_blocks.blocks_count', $blocks, ['count' => $blocks]),
            trans_choice('admin.saved_blocks.used_heading', $usages, ['count' => $usages]),
            $block->updated_at ? __('admin.saved_blocks.updated_heading', ['time' => $block->updated_at->diffForHumans()]) : null,
        ], icon: 'heroicon-o-square-3-stack-3d');
    }

    protected function getHeaderActions(): array
    {
        return [
            ...$this->localeSwitcherActions(),
            ActionGroup::make([
                Action::make('duplicate')->label(__('admin.saved_blocks.duplicate'))->icon(Heroicon::OutlinedDocumentDuplicate)
                    ->action(fn (SavedBlock $record) => $this->redirect(SavedBlockResource::getUrl('edit', ['record' => SavedBlockResource::duplicate($record)]))),
                DeleteAction::make(),
            ])->label(__('admin.themes.more'))->link()->color('gray')->icon(Heroicon::ChevronDown)->iconPosition('after'),
            $this->headerSaveAction(),
        ];
    }
}
