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
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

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

    public function getSubheading(): string|Htmlable|null
    {
        $count = SavedBlock::query()->count();

        // Na telefóne iba počet, vysvetlenie je v rámčeku nad zoznamom (F-M-Sekcie).
        return new HtmlString(e(trans_choice('admin.saved_blocks.summary', $count, ['count' => $count]))
            .'<span class="admin-mobile-hidden"> · '.e(__('admin.saved_blocks.summary_hint')).'</span>');
    }

    /** Telefón: vysvetlenie v zvýraznenom rámčeku nad zoznamom. */
    public function tableToolbarAfter(): HtmlString
    {
        return new HtmlString('<div class="admin-notice admin-mobile-only admin-toolbar-notice">'.e(__('admin.saved_blocks.mobile_hint')).'</div>');
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label(__('admin.saved_blocks.add'))];
    }
}
