<?php

namespace Modules\Catalog\CustomFields;

use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

enum CustomFieldType: string implements HasIcon, HasLabel
{
    case Text = 'text';
    case Textarea = 'textarea';
    case Number = 'number';
    case Boolean = 'boolean';
    case Select = 'select';
    case MultiSelect = 'multiselect';
    case Date = 'date';
    case Color = 'color';
    case Url = 'url';

    public function getLabel(): string
    {
        return __('catalog::admin.custom_fields.types.'.$this->value);
    }

    /** Ikona typu hodnoty v zozname parametrov. */
    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Text => Heroicon::OutlinedLanguage,
            self::Textarea => Heroicon::OutlinedBars3BottomLeft,
            self::Number => Heroicon::OutlinedHashtag,
            self::Boolean => Heroicon::OutlinedCheckCircle,
            self::Select, self::MultiSelect => Heroicon::OutlinedListBullet,
            self::Date => Heroicon::OutlinedCalendarDays,
            self::Color => Heroicon::OutlinedSwatch,
            self::Url => Heroicon::OutlinedLink,
        };
    }

    /**
     * Stĺpec, v ktorom sa hodnota ukladá.
     */
    public function column(): string
    {
        return match ($this) {
            self::Textarea => 'value_text',
            self::Number => 'value_number',
            self::Boolean => 'value_boolean',
            self::MultiSelect => 'value_json',
            default => 'value_string',
        };
    }

    public function hasOptions(): bool
    {
        return $this === self::Select || $this === self::MultiSelect;
    }

    /**
     * Dá sa podľa poľa filtrovať v kategórii?
     */
    public function isFilterable(): bool
    {
        return in_array($this, [self::Select, self::MultiSelect, self::Boolean, self::Number, self::Color], true);
    }

    /** Obsah ikony typu (SVG 24×24, ťah) podľa návrhu F-Parametre. */
    public function svgPaths(): string
    {
        return match ($this) {
            self::Text => '<path d="M5 6h14M12 6v13M9 19h6"/>',
            self::Textarea => '<path d="M4 6h16M4 10h16M4 14h16M4 18h10"/>',
            self::Number => '<path d="M5 9h14M5 15h14M10 4 8 20M16 4l-2 16"/>',
            self::Boolean => '<rect x="2" y="7" width="20" height="10" rx="5"/><circle cx="16" cy="12" r="3"/>',
            self::Select, self::MultiSelect => '<path d="M9 6h11M9 12h11M9 18h11"/><circle cx="4.5" cy="6" r="1"/><circle cx="4.5" cy="12" r="1"/><circle cx="4.5" cy="18" r="1"/>',
            self::Date => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
            self::Color => '<path d="M12 3s6 7 6 11a6 6 0 0 1-12 0c0-4 6-11 6-11z"/>',
            self::Url => '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
        };
    }

    /** Celá ikona typu v zadanej veľkosti. */
    public function svg(int $size): string
    {
        return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$this->svgPaths().'</svg>';
    }

    /**
     * Farby dlaždice typu v mobilnom zozname (F-M-Parametre).
     *
     * @return array{bg: string, fg: string}
     */
    public function tone(): array
    {
        return match ($this) {
            self::Select, self::MultiSelect => ['bg' => '#eef2ff', 'fg' => '#4f46e5'],
            self::Number => ['bg' => '#ecfeff', 'fg' => '#0891b2'],
            self::Boolean => ['bg' => '#ecfdf5', 'fg' => '#059669'],
            self::Color => ['bg' => '#fdf2f8', 'fg' => '#db2777'],
            self::Date => ['bg' => '#fffbeb', 'fg' => '#d97706'],
            self::Url => ['bg' => '#eff6ff', 'fg' => '#2563eb'],
            default => ['bg' => '#f3f4f6', 'fg' => '#4b5563'],
        };
    }
}
