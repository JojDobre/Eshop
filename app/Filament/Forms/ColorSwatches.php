<?php

namespace App\Filament\Forms;

use Closure;
use Filament\Forms\Components\Field;

/**
 * Výber farby z pripravených vzoriek s možnosťou vlastnej farby (tlačidlo „+“ otvorí výber farby).
 * Stav je hex kód farby (#rrggbb).
 */
class ColorSwatches extends Field
{
    /** Predvolené vzorky: fialová, modrá, tyrkysová, zelená, horčicová, oranžová, červená, ružová. */
    public const PALETTE = ['#4F46E5', '#2563EB', '#0891B2', '#16A34A', '#CA8A04', '#EA580C', '#DC2626', '#DB2777'];

    protected string $view = 'filament.forms.color-swatches';

    /** @var list<string>|Closure */
    protected array|Closure $swatches = self::PALETTE;

    protected bool|Closure $allowsCustom = true;

    protected bool|Closure $isCodeHidden = false;

    protected function setUp(): void
    {
        parent::setUp();

        $this->rule('regex:/^#[0-9a-fA-F]{6}$/');
    }

    /** @param  list<string>|Closure  $swatches */
    public function swatches(array|Closure $swatches): static
    {
        $this->swatches = $swatches;

        return $this;
    }

    public function allowsCustom(bool|Closure $condition = true): static
    {
        $this->allowsCustom = $condition;

        return $this;
    }

    /** Bez hex kódu pod vzorkami (štítky). */
    public function hideCode(bool|Closure $condition = true): static
    {
        $this->isCodeHidden = $condition;

        return $this;
    }

    public function isCodeHidden(): bool
    {
        return (bool) $this->evaluate($this->isCodeHidden);
    }

    /** @return list<string> */
    public function getSwatches(): array
    {
        return array_values($this->evaluate($this->swatches));
    }

    public function isCustomAllowed(): bool
    {
        return (bool) $this->evaluate($this->allowsCustom);
    }
}
