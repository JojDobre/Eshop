<?php

namespace App\Filament;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Support\Enums\Size;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/**
 * Jednotné predvolené správanie polí a tabuliek v celej administrácii.
 */
final class AdminDefaults
{
    public static function register(): void
    {
        // Dátumy vo formáte podľa jazyka administrácie (napr. 9. 11. 2026) s kalendárom, nie natívne pole
        // prehliadača, ktoré ukazuje formát podľa jazyka systému (napr. 11/09/2026).
        $dateFormat = fn () => app()->getLocale() === 'en' ? 'j M Y' : 'j. n. Y';

        DatePicker::configureUsing(fn (DatePicker $picker) => $picker
            ->native(false)
            ->displayFormat($dateFormat)
            ->firstDayOfWeek(1)
            ->closeOnDateSelection());

        DateTimePicker::configureUsing(function (DateTimePicker $picker) use ($dateFormat): void {
            if ($picker instanceof DatePicker) {
                return;
            }

            $picker->native(false)
                ->displayFormat(fn () => $dateFormat().' H:i')
                ->seconds(false)
                ->firstDayOfWeek(1);
        });

        // Pridanie a úprava záznamu v okne bočného editora: na desktope ukotvený panel vedľa tabuľky,
        // na mobile spodný panel (vzhľad rieši theme.css cez triedu admin-side-editor).
        foreach ([CreateAction::class, EditAction::class, ViewAction::class] as $action) {
            $action::configureUsing(fn ($instance) => $instance
                ->slideOver()
                ->modalWidth(Width::Large)
                ->extraModalWindowAttributes(['class' => 'admin-side-editor']));
        }

        // Tlačidlo pre nový záznam so znamienkom plus ako v návrhu.
        CreateAction::configureUsing(fn (CreateAction $action) => $action->icon(Heroicon::Plus));

        // Lišta tabuľky podľa návrhu: tlačidlo „Filtre“ s textom, zoskupenie skryté v ponuke.
        Table::configureUsing(fn (Table $table) => $table
            ->paginationPageOptions([10, 25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->groupingSettingsInDropdownOnDesktop()
            ->filtersTriggerAction(fn (Action $action) => $action
                ->button()
                ->outlined()
                ->size(Size::Small)
                ->icon(Heroicon::AdjustmentsHorizontal)));
    }
}
