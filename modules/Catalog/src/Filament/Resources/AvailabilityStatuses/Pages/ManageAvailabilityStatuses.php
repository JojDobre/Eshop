<?php

namespace Modules\Catalog\Filament\Resources\AvailabilityStatuses\Pages;

use App\Filament\Concerns\HasListSummary;
use App\Filament\Concerns\HasSidePanel;
use Filament\Resources\Pages\ManageRecords;
use Modules\Catalog\Filament\Resources\AvailabilityStatuses\AvailabilityStatusResource;
use Modules\Catalog\Models\AvailabilityStatus;

class ManageAvailabilityStatuses extends ManageRecords
{
    use HasListSummary;
    use HasSidePanel;

    protected static string $resource = AvailabilityStatusResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->panelCreateAction()];
    }

    protected function summaryKeys(): array
    {
        return ['catalog::admin.availability.summary', 'catalog::admin.availability.hint'];
    }

    /** Stavy s upozornením (mobilný podnadpis „2 potrebujú pozornosť“). */
    protected function attentionCount(): ?int
    {
        return AvailabilityStatus::query()->withCount('products')->get()
            ->filter(fn (AvailabilityStatus $status) => AvailabilityStatusResource::warnings($status) !== [])
            ->count();
    }

    protected function panelName(): string
    {
        return 'availability_status';
    }
}
