<?php

namespace Modules\Reservations\Filament\Resources\BookingResources\Pages;

use App\Filament\Concerns\HasSidePanel;
use Filament\Resources\Pages\ManageRecords;
use Modules\Reservations\Filament\Resources\BookingResources\BookingResourceResource;

class ManageBookingResources extends ManageRecords
{
    use HasSidePanel;

    protected static string $resource = BookingResourceResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->panelCreateAction()];
    }

    public function getSubheading(): ?string
    {
        return __('reservations::admin.resources.subheading');
    }

    protected function panelName(): string
    {
        return 'booking_resource';
    }
}
