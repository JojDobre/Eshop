<?php

namespace App\Filament\Concerns;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

/**
 * Podnadpis zoznamu: počet záznamov a krátke vysvetlenie („6 štítkov · zobrazujú sa na karte produktu“).
 * Stránka uvedie kľúč prekladu s tvarmi podľa počtu (summary) a voliteľne vysvetlenie (hint).
 *
 * Ak stránka vráti počet záznamov s upozornením (attentionCount), na mobile sa namiesto vysvetlenia
 * zobrazí „2 potrebujú pozornosť“ (návrh F-M-*).
 */
trait HasListSummary
{
    abstract protected function summaryKeys(): array;

    /** Počet záznamov, ktoré potrebujú pozornosť (null = stránka ho neukazuje). */
    protected function attentionCount(): ?int
    {
        return null;
    }

    public function getSubheading(): string|Htmlable|null
    {
        [$summary, $hint] = $this->summaryKeys() + [null, null];
        $count = static::getResource()::getEloquentQuery()->count();
        $total = trans_choice($summary, $count, ['count' => $count]);
        $attention = $this->attentionCount();

        if ($attention === null) {
            return collect([$total, $hint ? __($hint) : null])->filter()->implode(' · ');
        }

        return new HtmlString(e($total)
            .($hint ? '<span class="admin-mobile-hidden"> · '.e(__($hint)).'</span>' : '')
            .($attention > 0 ? '<span class="admin-mobile-only"> · '.e(trans_choice('admin.list.needs_attention', $attention, ['count' => $attention])).'</span>' : ''));
    }
}
