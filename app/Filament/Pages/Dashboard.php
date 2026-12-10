<?php

namespace App\Filament\Pages;

use Filament\Actions\Action;
use Filament\Pages\Dashboard as BaseDashboard;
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

    public function getSubheading(): ?string
    {
        return Str::ucfirst(now()->locale(app()->getLocale())->translatedFormat('l j. F'));
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return array_values(array_filter([
            class_exists(ProductResource::class) && ProductResource::canCreate()
                ? Action::make('newProduct')->label(__('admin.dashboard.new_product'))->icon('heroicon-o-plus')->color('gray')->url(ProductResource::getUrl('create'))
                : null,
            class_exists(OrderResource::class) && OrderResource::canAccess()
                ? Action::make('orders')->label(__('admin.dashboard.orders'))->icon('heroicon-o-clipboard-document-list')->url(OrderResource::getUrl('index'))
                : null,
        ]));
    }

    public function getColumns(): int|array
    {
        return ['default' => 1, 'lg' => 12];
    }
}
