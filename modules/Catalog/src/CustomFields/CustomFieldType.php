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
}
