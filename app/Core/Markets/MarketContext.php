<?php

namespace App\Core\Markets;

use App\Models\Market;

/**
 * Trh, v ktorom zákazník práve nakupuje. Nastaví ho obchod podľa adresy; v administrácii
 * a pri spracovaní na pozadí trh nie je (platia bežné ceny).
 */
class MarketContext
{
    private ?Market $current = null;

    public function current(): ?Market
    {
        return $this->current;
    }

    public function set(?Market $market): void
    {
        $this->current = $market;
    }

    /**
     * Vykoná kód v inom trhu (napr. e-mail k objednávke z iného trhu).
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public function using(?Market $market, callable $callback): mixed
    {
        $previous = $this->current;
        $this->current = $market;

        try {
            return $callback();
        } finally {
            $this->current = $previous;
        }
    }

    /** Platia v danej mene ceny trhu? (Iba v mene trhu – inde sa použije bežná cena.) */
    public function pricingFor(string $currency): ?Market
    {
        return $this->current !== null && $this->current->currency === $currency ? $this->current : null;
    }
}
