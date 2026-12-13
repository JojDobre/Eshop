<?php

namespace App\Filament\Tables;

use App\Core\Content\ShopLocales;
use BackedEnum;
use Closure;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;

/**
 * Spoločné stĺpce zoznamov podľa návrhu administrácie: farebný názov, vzorka farby, použitie a upozornenia.
 */
final class AdminColumns
{
    /** Dátum ako „dnes“, „včera“ alebo „7. 12.“ (s rokom, ak nie je tohtoročný). */
    public static function relativeDay(Carbon $date): string
    {
        return match (true) {
            $date->isToday() => __('admin.list.today'),
            $date->isYesterday() => __('admin.list.yesterday'),
            default => $date->format('j. n.').($date->year !== now()->year ? ' '.$date->year : ''),
        };
    }

    /** Čas ako „pred 2 h“ (dnes), „včera“, „pred 3 dňami“ (do týždňa) alebo „12. 11.“ – zoznam hodnotení. */
    public static function relativeTime(Carbon $date): string
    {
        return match (true) {
            $date->isToday() => $date->diffForHumans(short: true),
            $date->isYesterday() => __('admin.list.yesterday'),
            $date->greaterThan(now()->subDays(7)) => $date->diffForHumans(),
            default => $date->format('j. n.').($date->year !== now()->year ? ' '.$date->year : ''),
        };
    }

    /** Názov ako farebný štítok (farba pozadia a textu zo stĺpcov záznamu). */
    public static function coloredName(string $name, string $label, string $color = 'color', ?string $textColor = null): TextColumn
    {
        return TextColumn::make($name)->label($label)
            ->formatStateUsing(function (?string $state, Model $record) use ($color, $textColor): HtmlString {
                $style = $textColor !== null
                    ? 'background:'.e($record->{$color}).';color:'.e($record->{$textColor})
                    : 'color:'.e($record->{$color});

                return new HtmlString('<span class="'.($textColor !== null ? 'admin-tag' : 'admin-dot-text').'" style="'.$style.'">'.e($state).'</span>');
            })
            ->searchable();
    }

    /** Áno / Nie s ikonou (fajka alebo krížik). */
    public static function yesNo(string $name, string $label): TextColumn
    {
        return TextColumn::make($name)->label($label)
            ->formatStateUsing(fn ($state) => $state ? __('admin.list.yes') : __('admin.list.no'))
            ->icon(fn ($state) => $state ? Heroicon::Check : Heroicon::XMark)
            ->iconColor(fn ($state) => $state ? 'success' : 'gray')
            ->color(fn ($state) => $state ? null : 'gray');
    }

    /**
     * Ikona záznamu v jemnom štvorčeku (typ produktu, doplnok, sklad).
     *
     * @param  Closure(Model): (BackedEnum|string)|BackedEnum|string  $icon
     */
    public static function iconTile(Closure|BackedEnum|string $icon, ?string $tone = null): ViewColumn
    {
        return ViewColumn::make('icon_tile')->label('')
            ->state(fn (Model $record) => $icon instanceof Closure ? $icon($record) : $icon)
            ->view('filament.tables.icon-tile')
            ->viewData(['tone' => $tone])
            ->width('1%')
            ->extraCellAttributes(['data-mobile' => 'hidden']);
    }

    /**
     * Malý obrázok záznamu (napr. titulný obrázok článku); bez obrázka ikona v štvorčeku.
     *
     * @param  Closure(Model): ?string  $url
     */
    public static function thumb(Closure $url, BackedEnum|string $icon): ViewColumn
    {
        return ViewColumn::make('thumb')->label('')
            ->state(fn (Model $record) => ['url' => $url($record), 'icon' => $icon])
            ->view('filament.tables.thumb')
            ->width('1%')
            ->extraCellAttributes(['data-mobile' => 'hidden']);
    }

    /** Iniciály názvu (najviac dve písmená), napr. „Keramika Modra“ → „KM“. */
    public static function initials(string $name): string
    {
        $parts = preg_split('/\s+/u', trim($name)) ?: [];

        return mb_strtoupper(collect($parts)->filter()->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode('')) ?: '?';
    }

    /**
     * Farby dlaždice podľa poradia (indigo, tyrkys, zelená, ružová, oranžová, fialová) ako v F-Vyrobcovia.
     *
     * @return array{bg: string, fg: string}
     */
    public static function paletteTone(int $index): array
    {
        $tones = [
            ['bg' => '#eef2ff', 'fg' => '#4f46e5'],
            ['bg' => '#ecfeff', 'fg' => '#0891b2'],
            ['bg' => '#ecfdf5', 'fg' => '#059669'],
            ['bg' => '#fdf2f8', 'fg' => '#db2777'],
            ['bg' => '#fff7ed', 'fg' => '#ea580c'],
            ['bg' => '#f5f3ff', 'fg' => '#7c3aed'],
        ];

        return $tones[(($index % 6) + 6) % 6];
    }

    /**
     * Názov s dlaždicou iniciál a údajom pod ním (výrobca, sklad): dlaždica 36 px s polomerom 10, medzera 12 px.
     *
     * @param  Closure(Model): string  $meta
     */
    public static function initialsName(string $name, string $label, Closure $meta): TextColumn
    {
        return TextColumn::make($name)->label($label)
            ->formatStateUsing(function (Model $record) use ($name, $meta) {
                $tone = self::paletteTone((int) $record->getKey() - 1);

                return new HtmlString('<span class="admin-initials-name"><span class="admin-initials-tile" style="background:'.$tone['bg'].';color:'.$tone['fg'].'">'
                    .e(self::initials((string) $record->{$name})).'</span><span class="admin-initials-text"><span class="admin-initials-title">'
                    .e((string) $record->{$name}).'</span><span class="admin-initials-meta">'.e($meta($record)).'</span></span></span>');
            })
            ->extraCellAttributes(['data-mobile' => 'hidden']);
    }

    /** Farebná vzorka s hex kódom. */
    public static function swatch(string $name, string $label): TextColumn
    {
        return TextColumn::make($name)->label($label)
            ->formatStateUsing(fn (?string $state) => new HtmlString('<span class="admin-swatch-cell"><i style="background:'.e($state).'"></i>'.e(strtoupper((string) $state)).'</span>'))
            ->extraCellAttributes(['data-mobile' => 'hidden']);
    }

    /**
     * Úchyt na presunutie riadku (poradie sa mení potiahnutím bez prepínania režimu, ako v návrhu).
     * Tabuľka musí byť ->reorderable(); prepínacie tlačidlo radenia skryje AdminPanelProvider.
     */
    public static function dragHandle(): ViewColumn
    {
        return ViewColumn::make('admin_drag')
            ->label('')
            ->state(fn (Model $record) => (string) $record->getKey())
            ->view('filament.tables.drag-handle')
            ->disabledClick()
            ->extraHeaderAttributes(['class' => 'admin-drag-cell'])
            ->extraCellAttributes(['class' => 'admin-drag-cell', 'data-mobile' => 'hidden']);
    }

    /**
     * Riadok zoznamu na telefóne podľa návrhu F-M-*: farebná dlaždica, názov, údaj pod ním (alebo text prvého
     * upozornenia), ikona upozornenia a šípka. Zobrazí sa iba v kompaktnom zozname (telefón); ostatné stĺpce sa tam skryjú.
     *
     * @param  Closure(Model): array{bg: string, fg?: string, icon?: string, text?: string, dot?: string}  $tile
     * @param  Closure(Model): string  $meta
     * @param  (Closure(Model): list<array{text: string}>)|null  $warnings
     */
    public static function mobileRow(Closure $tile, Closure $title, Closure $meta, ?Closure $warnings = null, ?Closure $badge = null, ?Closure $amount = null, ?Closure $group = null): ViewColumn
    {
        return ViewColumn::make('admin_mobile')
            ->label('')
            // Záznam môže byť model aj pole (napr. zoznam modulov).
            ->state(fn (Model|array $record) => [
                'tile' => $tile($record),
                'title' => (string) $title($record),
                'meta' => (string) $meta($record),
                'warning' => $warnings ? ($warnings($record)[0]['text'] ?? null) : null,
                // Voliteľný štítok vpravo (napr. „Vypnutý“ – F-M-Doplnky).
                'badge' => $badge ? $badge($record) : null,
                // Voliteľná suma vpravo namiesto šípky: text alebo ['text' => …, 'tone' => danger] (F-M-Doklady).
                'amount' => $amount ? $amount($record) : null,
                // Voliteľný nadpis skupiny nad prvým riadkom skupiny (napr. „V päte“ – F-M-Stranky).
                'group' => $group ? $group($record) : null,
            ])
            ->view('filament.tables.mobile-row')
            ->extraHeaderAttributes(['class' => 'admin-mrow-cell'])
            ->extraCellAttributes(['class' => 'admin-mrow-cell', 'data-mobile' => 'primary']);
    }

    /**
     * Počet použití („12 produktov“, „žiadny produkt“) z withCount stĺpca.
     *
     * @param  string  $key  kľúč prekladu s tvarmi podľa počtu, napr. admin.list.products_count
     */
    public static function usage(string $name, string $label, string $key = 'admin.list.products_count'): TextColumn
    {
        return TextColumn::make($name)->label($label)
            ->formatStateUsing(fn ($state) => (int) $state === 0
                ? __($key === 'admin.list.products_count' ? 'admin.list.no_products' : 'admin.list.unused')
                : trans_choice($key, (int) $state, ['count' => (int) $state]))
            ->color(fn ($state) => (int) $state === 0 ? 'gray' : null)
            ->extraCellAttributes(['class' => 'admin-usage-cell'])
            ->sortable();
    }

    /**
     * Upozornenia k záznamu (fajka alebo počet s bublinou).
     *
     * @param  Closure(Model): list<array{text: string, tone?: string, fix?: string, url?: string}>  $warnings
     */
    public static function warnings(Closure $warnings): ViewColumn
    {
        // Na tablete skrátená hlavička „Upoz.“ (úzky stĺpec), ako v návrhu.
        return ViewColumn::make('warnings')
            ->label(new HtmlString('<span class="admin-tablet-hidden">'.e(__('admin.list.warnings')).'</span><span class="admin-tablet-only">'.e(__('admin.list.warnings_short')).'</span>'))
            ->state(fn (Model $record) => $warnings($record))
            ->view('filament.tables.warnings')
            // Bez obalu kliknutia na riadok (tlačidlo v tlačidle by rozbilo bublinu).
            ->disabledClick()
            ->alignCenter();
    }

    /**
     * Upozornenie na chýbajúci preklad atribútu (iba pri viacjazyčnom obchode).
     *
     * @param  ?string  $url  odkaz „Preložiť“ (napr. úprava záznamu v paneli)
     * @return list<array{text: string, tone: string, fix?: string, url?: string}>
     */
    public static function missingTranslation(Model $record, string $attribute = 'name', ?string $url = null): array
    {
        $locales = app(ShopLocales::class);

        if (! $locales->isMultilingual()) {
            return [];
        }

        $missing = collect($locales->enabled())
            ->reject(fn (string $locale) => filled($record->getTranslation($attribute, $locale, false)))
            ->map(fn (string $locale) => trans()->has('admin.list.language_to.'.$locale)
                ? __('admin.list.language_to.'.$locale)
                : strtoupper($locales->urlCode($locale)))
            ->values();

        if ($missing->isEmpty()) {
            return [];
        }

        $warning = ['text' => __('admin.list.missing_translation', ['languages' => $missing->implode(', ')]), 'tone' => 'warning'];

        return [$url === null ? $warning : $warning + ['fix' => __('admin.list.translate'), 'url' => $url]];
    }
}
