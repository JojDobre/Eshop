<?php

namespace Modules\Invoices\Filament\Resources\Invoices\Pages;

use App\Filament\Settings\SettingsLinkAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Invoices\Filament\Pages\ManageInvoiceSettings;
use Modules\Invoices\Filament\Resources\Invoices\InvoiceResource;

class ListInvoices extends ListRecords
{
    protected static string $resource = InvoiceResource::class;

    protected function getHeaderActions(): array
    {
        return [SettingsLinkAction::make(ManageInvoiceSettings::class)];
    }
}
