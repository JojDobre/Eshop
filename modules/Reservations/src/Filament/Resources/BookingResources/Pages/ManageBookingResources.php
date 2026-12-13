<?php

namespace Modules\Reservations\Filament\Resources\BookingResources\Pages;

use App\Filament\Concerns\HasSidePanel;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Modules\Reservations\Filament\Resources\BookingResources\BookingResourceResource;

class ManageBookingResources extends ManageRecords
{
    /** Na telefóne krátky nadpis (F-M-RezSluzby, F-M-RezZdroje). */
    public function getHeading(): string|Htmlable
    {
        return new HtmlString('<span class="admin-mobile-hidden">'.e(parent::getHeading()).'</span><span class="admin-mobile-only">'.e(__('reservations::admin.resources.heading_short')).'</span>');
    }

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
