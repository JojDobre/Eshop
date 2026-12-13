<?php

namespace Modules\Reservations\Filament\Resources\Services\Pages;

use App\Filament\Concerns\HasSidePanel;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Modules\Reservations\Filament\Resources\Services\ServiceResource;

class ManageServices extends ManageRecords
{
    /** Na telefóne krátky nadpis (F-M-RezSluzby, F-M-RezZdroje). */
    public function getHeading(): string|Htmlable
    {
        return new HtmlString('<span class="admin-mobile-hidden">'.e(parent::getHeading()).'</span><span class="admin-mobile-only">'.e(__('reservations::admin.services.heading_short')).'</span>');
    }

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
