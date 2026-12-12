<?php

namespace Modules\Reservations\Filament\Resources\Closures\Pages;

use App\Filament\Concerns\HasSidePanel;
use Filament\Resources\Pages\ManageRecords;
use Modules\Reservations\Filament\Resources\Closures\ClosureResource;

class ManageClosures extends ManageRecords
{
    use HasSidePanel;

    protected static string $resource = ClosureResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->panelCreateAction()];
    }

    public function getSubheading(): ?string
    {
        return __('reservations::admin.closures.subheading');
    }

    protected function panelName(): string
    {
        return 'booking_closure';
    }
}
