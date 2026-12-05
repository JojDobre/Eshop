<?php

namespace Modules\Payments;

use App\Core\Content\TranslatableModels;
use App\Core\Events\EshopInstalled;
use App\Core\Modules\ModuleServiceProvider;
use App\Core\Setup\SetupChecklist;
use App\Core\Setup\SetupStep;
use Illuminate\Support\Facades\Event;
use Modules\Payments\Filament\Resources\PaymentMethods\PaymentMethodResource;
use Modules\Payments\Listeners\CreateDefaultPaymentMethods;
use Modules\Payments\Models\PaymentMethod;

class PaymentsServiceProvider extends ModuleServiceProvider
{
    protected function moduleName(): string
    {
        return 'payments';
    }

    public function boot(): void
    {
        parent::boot();

        // Preložiteľný obsah (hromadný preklad).
        $this->app->make(TranslatableModels::class)->register(PaymentMethod::class, fn () => __('payments::admin.plural'));

        Event::listen(EshopInstalled::class, CreateDefaultPaymentMethods::class);

        // Krok kontrolného zoznamu „Spustenie obchodu“ na nástenke.
        $this->app->make(SetupChecklist::class)->register(new SetupStep(
            key: 'payments',
            label: fn () => __('payments::admin.setup_step.label'),
            help: fn () => __('payments::admin.setup_step.help'),
            isDone: fn (): bool => PaymentMethod::query()->where('is_active', true)->exists(),
            url: fn (): ?string => PaymentMethodResource::canAccess() ? PaymentMethodResource::getUrl() : null,
            sort: 40,
        ));
    }
}
