<?php

namespace Modules\Orders;

use App\Settings\CompanySettings;
use App\Settings\GeneralSettings;
use Barryvdh\DomPDF\Facade\Pdf;
use Modules\Orders\Models\Order;

/**
 * Objednávka na tlač pre obchodníka (príloha upozornenia na novú objednávku, tlač z administrácie).
 */
class OrderSheetPdf
{
    public function render(Order $order): string
    {
        $previous = app()->getLocale();
        // Pre obchodníka v jazyku administrácie obchodu.
        app()->setLocale($this->locale());

        try {
            $order->loadMissing('items', 'market');

            return Pdf::loadView('orders::pdf.order-sheet', [
                'order' => $order,
                'company' => app(CompanySettings::class),
                'shopName' => app(GeneralSettings::class)->shop_name,
                'fields' => CheckoutFields::display($order->id),
            ])->setPaper('a4')->output();
        } finally {
            app()->setLocale($previous);
        }
    }

    public function filename(Order $order): string
    {
        return 'objednavka-'.$order->number.'.pdf';
    }

    private function locale(): string
    {
        $locale = app(GeneralSettings::class)->default_locale;

        return in_array($locale, ['sk', 'cs', 'en'], true) ? $locale : 'en';
    }
}
