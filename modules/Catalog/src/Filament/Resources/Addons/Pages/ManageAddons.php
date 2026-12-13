<?php

namespace Modules\Catalog\Filament\Resources\Addons\Pages;

use App\Core\Support\CurrencyContext;
use App\Filament\Concerns\HasSidePanel;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Modules\Catalog\Filament\Resources\Addons\AddonResource;
use Modules\Catalog\Models\Addon;

class ManageAddons extends ManageRecords
{
    use HasSidePanel;

    protected static string $resource = AddonResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->panelCreateAction()];
    }

    /** Na počítači „4 doplnky · zákazník si ich pridá…“, na tablete a mobile „4 doplnky · 3 aktívne“ (F-Doplnky). */
    public function getSubheading(): string|Htmlable|null
    {
        $count = Addon::query()->count();
        $active = Addon::query()->where('is_active', true)->count();

        return new HtmlString(e(trans_choice('catalog::admin.addon.summary', $count, ['count' => $count]))
            .'<span class="admin-desktop-only"> · '.e(__('catalog::admin.addon.hint')).'</span>'
            .'<span class="admin-desktop-hidden"> · '.e(trans_choice('catalog::admin.addon.summary_active', $active, ['count' => $active])).'</span>');
    }

    /** Nápoveda v lište zoznamu (F-Doplnky). */
    public function reorderHint(): string
    {
        return __('admin.list.reorder_hint');
    }

    /** Na mobile je počet nad nadpisom (F-M-Doplnky). */
    public function getPageClasses(): array
    {
        return [...parent::getPageClasses(), 'admin-mhead-top'];
    }

    protected function panelName(): string
    {
        return 'addon';
    }

    protected function panelCreateData(array $data): array
    {
        return [...$data, 'price' => $data['price'] ?? 0, 'currency' => app(CurrencyContext::class)->current()];
    }
}
