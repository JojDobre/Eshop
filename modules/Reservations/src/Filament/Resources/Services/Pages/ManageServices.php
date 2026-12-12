<?php

namespace Modules\Reservations\Filament\Resources\Services\Pages;

use App\Filament\Concerns\HasSidePanel;
use Filament\Resources\Pages\ManageRecords;
use Modules\Reservations\Filament\Resources\Services\ServiceResource;

class ManageServices extends ManageRecords
{
    use HasSidePanel;

    protected static string $resource = ServiceResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->panelCreateAction()];
    }

    public function getSubheading(): ?string
    {
        return __('reservations::admin.services.subheading');
    }

    protected function panelName(): string
    {
        return 'booking_service';
    }
}
