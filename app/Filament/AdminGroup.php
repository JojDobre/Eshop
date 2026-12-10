<?php

namespace App\Filament;

use Filament\Support\Icons\Heroicon;

/**
 * Skupiny v menu administrácie (poradie v menu je poradie prípadov).
 */
enum AdminGroup
{
    case Catalog;
    case Sales;
    case Content;
    case Reports;
    case System;
    case Settings;

    public function label(): string
    {
        return __('admin.navigation.'.strtolower($this->name));
    }

    /** Ikona skupiny v menu (položky v skupine sú bez ikon). */
    public function icon(): Heroicon
    {
        return match ($this) {
            self::Catalog => Heroicon::OutlinedTag,
            self::Sales => Heroicon::OutlinedShoppingCart,
            self::Content => Heroicon::OutlinedDocumentText,
            self::Reports => Heroicon::OutlinedChartBar,
            self::System => Heroicon::OutlinedServerStack,
            self::Settings => Heroicon::OutlinedCog6Tooth,
        };
    }
}
