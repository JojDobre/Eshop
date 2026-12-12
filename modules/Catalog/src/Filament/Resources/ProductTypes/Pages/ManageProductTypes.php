<?php

namespace Modules\Catalog\Filament\Resources\ProductTypes\Pages;

use App\Filament\Concerns\HasSidePanel;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Modules\Catalog\Filament\Resources\ProductTypes\ProductTypeResource;
use Modules\Catalog\Models\ProductType;

class ManageProductTypes extends ManageRecords
{
    use HasSidePanel;

    protected static string $resource = ProductTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->panelCreateAction()];
    }

    /** Na počítači „4 typy · určujú …“, na tablete a mobile „4 typy · 52 produktov“ (F-TypyProduktov). */
    public function getSubheading(): string|Htmlable|null
    {
        $count = ProductType::query()->count();
        $products = (int) ProductType::query()->withCount('products')->get()->sum('products_count');

        return new HtmlString(e(trans_choice('catalog::admin.product_type.summary', $count, ['count' => $count]))
            .'<span class="admin-desktop-only"> · '.e(__('catalog::admin.product_type.hint')).'</span>'
            .'<span class="admin-desktop-hidden"> · '.e(trans_choice('admin.list.products_count', $products, ['count' => $products])).'</span>');
    }

    /** Nápoveda v lište zoznamu (F-TypyProduktov). */
    public function reorderHint(): string
    {
        return __('catalog::admin.product_type.reorder_hint');
    }

    /** Na mobile je počet nad nadpisom (F-M-TypyProduktov). */
    public function getPageClasses(): array
    {
        return [...parent::getPageClasses(), 'admin-mhead-top'];
    }

    protected function panelName(): string
    {
        return 'product_type';
    }
}
