<?php

namespace App\Filament\Pages;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

/**
 * Hlavička detailu záznamu: obrázok (alebo ikona), názov a pod ním krátke údaje
 * („Viditeľný · 4 varianty · od 25,90 € · 2 upozornenia“).
 */
final class RecordHeading
{
    /**
     * @param  list<array{text: string, tone?: string|null, icon?: string|null, url?: string|null}|string|null>  $items  url: údaj je odkaz; tone: success (s bodkou), warning, danger, muted
     * @param  string|null  $initials  iniciály namiesto obrázka (napr. zákazník)
     * @param  list<array{text: string, color: string}|null>  $badges  štítky vedľa názvu (color: primary, danger, …)
     * @param  string  $tone  farba dlaždice bez obrázka: indigo (produkt), amber (kategória)
     */
    public static function make(string $title, array $items = [], ?string $image = null, string $icon = 'heroicon-o-photo', ?string $initials = null, array $badges = [], string $tone = 'indigo'): Htmlable
    {
        $badges = array_values(array_filter($badges, fn ($badge) => filled($badge['text'] ?? null)));

        $items = array_values(array_map(
            fn (array|string $item) => is_string($item) ? ['text' => $item] : $item,
            array_filter($items, fn ($item) => filled($item) && (! is_array($item) || filled($item['text'] ?? null))),
        ));

        return new HtmlString(view('filament.pages.record-heading', compact('title', 'items', 'image', 'icon', 'initials', 'badges', 'tone'))->render());
    }
}
