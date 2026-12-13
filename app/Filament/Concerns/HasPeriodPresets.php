<?php

namespace App\Filament\Concerns;

use Illuminate\Support\Carbon;

/**
 * Rýchly výber obdobia nad dátumami Od–Do (Tento mesiac, Minulý mesiac, …) – výkazy a exporty.
 * Stránka ukladá dátumy do $this->data['from'] a $this->data['to'].
 */
trait HasPeriodPresets
{
    /** @return array<string, array{0: Carbon, 1: Carbon}> */
    public function periodPresets(): array
    {
        $lastMonth = now()->subMonthNoOverflow();
        $lastQuarter = now()->subQuarterNoOverflow();

        return [
            'this_month' => [now()->startOfMonth(), now()->endOfMonth()],
            'last_month' => [$lastMonth->copy()->startOfMonth(), $lastMonth->copy()->endOfMonth()],
            'this_quarter' => [now()->firstOfQuarter(), now()->lastOfQuarter()],
            'last_quarter' => [$lastQuarter->copy()->firstOfQuarter(), $lastQuarter->copy()->lastOfQuarter()],
            'this_year' => [now()->startOfYear(), now()->endOfYear()],
        ];
    }

    public function applyPeriod(string $key): void
    {
        [$from, $to] = $this->periodPresets()[$key] ?? [null, null];

        if ($from === null) {
            return;
        }

        $this->data['from'] = $from->toDateString();
        $this->data['to'] = $to->toDateString();
    }

    /** Kľúč predvoľby, ktorej zodpovedajú zvolené dátumy (alebo null pri vlastnom období). */
    public function activePeriod(): ?string
    {
        $selected = [$this->data['from'] ?? null, $this->data['to'] ?? null];

        if (in_array(null, $selected, true)) {
            return null;
        }

        [$selectedFrom, $selectedTo] = array_map(fn ($date) => Carbon::parse($date)->toDateString(), $selected);

        foreach ($this->periodPresets() as $key => [$from, $to]) {
            if ($selectedFrom === $from->toDateString() && $selectedTo === $to->toDateString()) {
                return $key;
            }
        }

        return null;
    }

    /** Popis obdobia do nadpisu: „november 2026“, „3. štvrťrok 2026“, „rok 2026“ alebo „1. 11. – 30. 11. 2026“. */
    public function periodLabel(): string
    {
        return self::labelForPeriod(Carbon::parse($this->data['from'] ?? now()), Carbon::parse($this->data['to'] ?? now()));
    }

    /** Popis ľubovoľného obdobia (aj pre históriu exportov). */
    public static function labelForPeriod(Carbon $from, Carbon $to): string
    {
        return match (true) {
            $from->isSameDay($from->copy()->startOfYear()) && $to->isSameDay($from->copy()->endOfYear()) => __('admin.period.year', ['year' => $from->year]),
            $from->isSameDay($from->copy()->firstOfQuarter()) && $to->isSameDay($from->copy()->lastOfQuarter()) => __('admin.period.quarter', ['quarter' => $from->quarter, 'year' => $from->year]),
            $from->isSameDay($from->copy()->startOfMonth()) && $to->isSameDay($from->copy()->endOfMonth()) => $from->translatedFormat('F Y'),
            default => $from->format('j. n. Y').' – '.$to->format('j. n. Y'),
        };
    }
}
