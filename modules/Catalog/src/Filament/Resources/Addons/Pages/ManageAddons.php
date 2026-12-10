<?php

namespace Modules\Catalog\Filament\Resources\Addons\Pages;

use App\Core\Support\CurrencyContext;
use App\Filament\Concerns\HasListSummary;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Modules\Catalog\Filament\Resources\Addons\AddonResource;

class ManageAddons extends ManageRecords
{
    use HasListSummary;

    protected static string $resource = AddonResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->mutateDataUsing(fn (array $data) => [...$data, 'currency' => app(CurrencyContext::class)->current()])];
    }

    protected function summaryKeys(): array
    {
        return ['catalog::admin.addon.summary', 'catalog::admin.addon.hint'];
    }
}
