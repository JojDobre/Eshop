<?php

namespace App\Filament\Resources\SavedBlocks\Pages;

use App\Filament\Resources\SavedBlocks\SavedBlockResource;
use App\Models\SavedBlock;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSavedBlocks extends ListRecords
{
    protected static string $resource = SavedBlockResource::class;

    public function getSubheading(): ?string
    {
        $count = SavedBlock::query()->count();

        return trans_choice('admin.saved_blocks.summary', $count, ['count' => $count]).' · '.__('admin.saved_blocks.summary_hint');
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label(__('admin.saved_blocks.add'))];
    }
}
