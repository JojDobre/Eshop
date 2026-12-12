<?php

namespace Modules\Catalog\Filament\Resources\Addons\Pages;

use App\Core\Support\CurrencyContext;
use App\Filament\Concerns\HasListSummary;
use App\Filament\Concerns\HasSidePanel;
use Filament\Resources\Pages\ManageRecords;
use Modules\Catalog\Filament\Resources\Addons\AddonResource;

class ManageAddons extends ManageRecords
{
    use HasListSummary;
    use HasSidePanel;

    protected static string $resource = AddonResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->panelCreateAction()];
    }

    protected function summaryKeys(): array
    {
        return ['catalog::admin.addon.summary', 'catalog::admin.addon.hint'];
    }

    protected function panelName(): string
    {
        return 'addon';
    }

    protected function panelCreateData(array $data): array
    {
        return [...$data, 'currency' => app(CurrencyContext::class)->current()];
    }
}
