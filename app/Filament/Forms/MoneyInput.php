<?php

namespace App\Filament\Forms;

use App\Core\Support\CurrencyContext;
use App\Core\Support\Price;
use Filament\Forms\Components\TextInput;

/**
 * Pole na sumu: zobrazuje desatinné číslo (4,90), ukladá najmenšie jednotky meny (490).
 */
final class MoneyInput
{
    /** Kladná suma s najviac dvoma desatinnými miestami, s bodkou alebo čiarkou (12,90 aj 12.90). */
    public const RULE = 'regex:/^\\s*\\d{1,9}(?:[.,]\\d{1,2})?\\s*$/';

    public static function make(string $name, ?string $currency = null): TextInput
    {
        $currency ??= app(CurrencyContext::class)->current();

        return TextInput::make($name)
            ->rule(self::RULE)
            ->inputMode('decimal')
            ->suffix($currency)
            // Desatinný oddeľovač podľa jazyka administrácie („2,00“ v sk/cs, „2.00“ v en).
            ->formatStateUsing(fn ($state) => is_numeric($state) ? self::localized(Price::toDecimal((int) $state, $currency)) : $state)
            ->dehydrateStateUsing(fn ($state) => filled($state) ? Price::toMinor((string) $state, $currency) : null);
    }

    /** Symbol meny na zobrazenie v poli (€, Kč). */
    public static function symbol(string $currency): string
    {
        return (new \NumberFormatter(app()->getLocale().'@currency='.$currency, \NumberFormatter::CURRENCY))->getSymbol(\NumberFormatter::CURRENCY_SYMBOL);
    }

    public static function localized(string $decimal): string
    {
        $separator = (new \NumberFormatter(app()->getLocale(), \NumberFormatter::DECIMAL))->getSymbol(\NumberFormatter::DECIMAL_SEPARATOR_SYMBOL);

        return str_replace('.', $separator, $decimal);
    }
}
