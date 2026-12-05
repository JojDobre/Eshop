<?php

namespace App\Filament\Concerns;

use App\Filament\NewRecordTitle;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Stránka vytvorenia záznamu s prirodzeným nadpisom (napr. „Nový produkt“).
 */
trait HasNewRecordTitle
{
    public function getTitle(): string|Htmlable
    {
        return NewRecordTitle::for(static::getResource()::getModel()) ?? parent::getTitle();
    }
}
