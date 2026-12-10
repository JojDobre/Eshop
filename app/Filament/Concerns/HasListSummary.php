<?php

namespace App\Filament\Concerns;

/**
 * Podnadpis zoznamu: počet záznamov a krátke vysvetlenie („6 štítkov · zobrazujú sa na karte produktu“).
 * Stránka uvedie kľúč prekladu s tvarmi podľa počtu (summary) a voliteľne vysvetlenie (hint).
 */
trait HasListSummary
{
    abstract protected function summaryKeys(): array;

    public function getSubheading(): ?string
    {
        [$summary, $hint] = $this->summaryKeys() + [null, null];
        $count = static::getResource()::getEloquentQuery()->count();

        return collect([trans_choice($summary, $count, ['count' => $count]), $hint ? __($hint) : null])
            ->filter()->implode(' · ');
    }
}
