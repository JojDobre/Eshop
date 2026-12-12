<?php

namespace App\Filament\Pages;

use Filament\Actions\Action;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Modules\Catalog\Filament\Resources\Products\ProductResource;
use Modules\Orders\Filament\Resources\Orders\OrderResource;

/**
 * Nástenka: pozdrav s dátumom, rýchle tlačidlá a bloky z modulov (súhrn, na vybavenie, tržby, sklad).
 */
class Dashboard extends BaseDashboard
{
    public function getHeading(): string
    {
        $name = Str::of((string) filament()->getUserName(filament()->auth()->user()))->before(' ')->toString();
        $hour = (int) now()->format('G');
        $part = match (true) {
            $hour < 10 => 'morning',
            $hour < 18 => 'day',
            default => 'evening',
        };

        return __('admin.dashboard.greeting.'.$part, ['name' => $name]);
    }

    /** Dátum; na PC aj stav obchodu („obchod je otvorený“ alebo „v údržbe“). */
    public function getSubheading(): HtmlString
    {
        $date = Str::ucfirst(now()->locale(app()->getLocale())->translatedFormat('l j. F'));
        $status = __(app()->isDownForMaintenance() ? 'admin.dashboard.shop_maintenance' : 'admin.dashboard.shop_open');

        return new HtmlString(e($date).'<span class="admin-desktop-only"> · '.e($status).'</span>');
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        $user = filament()->auth()->user();
        $initial = mb_strtoupper(mb_substr((string) filament()->getUserName($user), 0, 1));

        return array_values(array_filter([
            // Mobil: vyhľadávanie (otvorí ponuku „Viac“ s hľadaním) a profil; ostatné tlačidlá sú pod súhrnom.
            Action::make('mobileSearch')->label(__('admin.shell.search_menu'))->icon('heroicon-o-magnifying-glass')->color('gray')
                ->alpineClickHandler("window.dispatchEvent(new CustomEvent('admin-more-search'))")
                ->extraAttributes(['class' => 'admin-mobile-only admin-icon-mobile']),
            Action::make('mobileProfile')->label($initial)->url(filament()->getProfileUrl())
                ->extraAttributes(['class' => 'admin-mobile-only admin-dash-avatar', 'aria-label' => (string) filament()->getUserName($user)]),
            class_exists(ProductResource::class) && ProductResource::canCreate()
                ? Action::make('newProduct')->label(__('admin.dashboard.new_product'))->icon('heroicon-o-plus')->color('gray')->url(ProductResource::getUrl('create'))->extraAttributes(['class' => 'admin-mobile-hidden'])
                : null,
            class_exists(OrderResource::class) && OrderResource::canAccess()
                ? Action::make('orders')->label(__('admin.dashboard.orders'))->icon('heroicon-o-shopping-bag')->url(OrderResource::getUrl('index'))->extraAttributes(['class' => 'admin-mobile-hidden'])
                : null,
        ]));
    }

    /**
     * @return array<string>
     */
    public function getPageClasses(): array
    {
        return [...parent::getPageClasses(), 'fi-page-dashboard'];
    }

    public function getColumns(): int|array
    {
        return ['default' => 1, 'lg' => 12];
    }
}
