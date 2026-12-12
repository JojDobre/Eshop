<?php

namespace App\Filament\Resources\SavedBlocks\Pages;

use App\Filament\Concerns\HasSidePanel;
use App\Filament\Resources\SavedBlocks\SavedBlockResource;
use App\Models\SavedBlock;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class ListSavedBlocks extends ListRecords
{
    use HasSidePanel;

    protected static string $resource = SavedBlockResource::class;

    protected function panelName(): string
    {
        return 'saved_block';
    }

    /** Nová sekcia sa skladá na vlastnej stránke (bloky), panel ukazuje detail vybranej. */
    public function panelCanCreate(): bool
    {
        return false;
    }

    /** Detail sekcie: upozornenie, bloky a kde je vložená. */
    protected function panelSchema(Schema $schema): Schema
    {
        $record = $this->panelRecord();

        return $schema->components($record instanceof SavedBlock ? [
            View::make('filament.saved-block-details')->viewData([
                'record' => $record,
                'usages' => SavedBlockResource::usages($record),
                'types' => SavedBlockResource::blockTypes($record),
            ]),
        ] : []);
    }

    public function panelFooterView(): ?string
    {
        return 'filament.saved-block-panel-foot';
    }

    public function duplicateInPanel(): void
    {
        $record = $this->panelRecord();

        if ($record instanceof SavedBlock) {
            $copy = SavedBlockResource::duplicate($record);
            Notification::make()->success()->title(__('admin.side_panel.created'))->send();
            $this->editInPanel((string) $copy->getKey(), $this->panelOpen);
        }
    }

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
