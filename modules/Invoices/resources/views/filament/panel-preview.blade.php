{{-- Náhľad dokladu otvoreného v bočnom paneli zoznamu dokladov. --}}
@if ($invoice = $getLivewire()->panelRecord())
    @include('invoices::filament.preview', ['invoice' => $invoice])
@endif
