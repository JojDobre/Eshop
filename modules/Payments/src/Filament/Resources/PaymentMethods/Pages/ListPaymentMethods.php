<?php

namespace Modules\Payments\Filament\Resources\PaymentMethods\Pages;

use App\Filament\Concerns\HasSidePanel;
use App\Filament\Settings\SettingsSubNavigation;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;
use Modules\Payments\Filament\Resources\PaymentMethods\PaymentMethodResource;
use Modules\Payments\Models\PaymentMethod;

/**
 * Spôsoby platby: zoznam s úpravou v bočnom paneli vpravo (ako v návrhu nastavení).
 */
class ListPaymentMethods extends ListRecords
{
    use HasSidePanel;
    use SettingsSubNavigation;

    protected static string $resource = PaymentMethodResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->panelCreateAction()];
    }

    /** Podnadpis: počet spôsobov a ako zmeniť poradie. */
    public function getSubheading(): string|Htmlable|null
    {
        $count = PaymentMethod::query()->count();

        return trans_choice('payments::admin.summary', $count, ['count' => $count]);
    }

    protected function panelName(): string
    {
        return 'payment_method';
    }
}
