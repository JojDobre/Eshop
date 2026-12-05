<?php

namespace Modules\Payments\Filament\Resources\PaymentMethods\Pages;

use App\Filament\Concerns\HasNewRecordTitle;
use Filament\Resources\Pages\CreateRecord;
use Modules\Payments\Filament\Resources\PaymentMethods\PaymentMethodResource;

class CreatePaymentMethod extends CreateRecord
{
    use HasNewRecordTitle;

    protected static string $resource = PaymentMethodResource::class;
}
