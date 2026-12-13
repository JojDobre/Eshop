<?php

namespace Modules\Reservations\Filament\Resources\Closures;

use App\Filament\Tables\AdminColumns;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use Modules\Reservations\Filament\ReservationsNav;
use Modules\Reservations\Filament\Resources\Bookings\BookingResource;
use Modules\Reservations\Filament\Resources\Closures\Pages\ManageClosures;
use Modules\Reservations\Models\BookingClosure;
use Modules\Reservations\Models\BookingResource as StaffResource;

/**
 * Sviatky (pre všetkých) a dovolenky (pre jedného zamestnanca či miestnosť).
 */
class ClosureResource extends Resource
{
    use ReservationsNav;

    protected static ?string $model = BookingClosure::class;

    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 53;

    protected static ?string $slug = 'reservation-closures';

    public static function getModelLabel(): string
    {
        return __('reservations::admin.closures.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('reservations::admin.closures.plural');
    }

    public static function form(Schema $schema): Schema
    {
        $t = fn (string $key) => __('reservations::admin.closures.'.$key);

        return $schema->columns(2)->components([
            // Pre koho: celá prevádzka alebo jeden zamestnanec či miestnosť (segmentový ovládač ako v návrhu).
            ToggleButtons::make('scope')->label($t('resource'))->grouped()->live()->dehydrated(false)->columnSpanFull()
                ->options(['everyone' => $t('everyone'), 'resource' => $t('one_resource')])
                ->default('everyone')
                ->afterStateHydrated(fn (ToggleButtons $component, Get $get) => $component->state(filled($get('booking_resource_id')) ? 'resource' : 'everyone')),
            Select::make('booking_resource_id')->label($t('one_resource'))->relationship('resource', 'name')->columnSpanFull()
                ->visible(fn (Get $get) => $get('scope') === 'resource')
                ->required(fn (Get $get) => $get('scope') === 'resource')
                ->dehydratedWhenHidden()
                ->dehydrateStateUsing(fn ($state, Get $get) => $get('scope') === 'resource' ? $state : null),
            Group::make([
                DatePicker::make('from_date')->label($t('from'))->required()->native(false),
                DatePicker::make('to_date')->label($t('to'))->required()->native(false)->afterOrEqual('from_date'),
            ])->columns(2)->columnSpanFull()->extraAttributes(['class' => 'admin-panel-pair']),
            TextInput::make('note')->label($t('note'))->helperText($t('note_help'))->maxLength(255)->columnSpanFull(),
        ]);
    }

    /** Obdobie v krátkom tvare: „24. – 26. 12. 2026“, „31. 12. 2026 – 1. 1. 2027“. */
    private static function period(BookingClosure $record): string
    {
        [$from, $to] = [$record->from_date, $record->to_date];

        return match (true) {
            $from->isSameDay($to) => $to->format('j. n. Y'),
            $from->isSameMonth($to) => $from->format('j.').' – '.$to->format('j. n. Y'),
            $from->isSameYear($to) => $from->format('j. n.').' – '.$to->format('j. n. Y'),
            default => $from->format('j. n. Y').' – '.$to->format('j. n. Y'),
        };
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $key) => __('reservations::admin.closures.'.$key);

        return $table
            ->columns([
                // Telefón (F-M-RezVolno): ikona kalendára, poznámka a „obdobie · pre koho“.
                AdminColumns::mobileRow(
                    tile: fn (BookingClosure $record) => [...($record->booking_resource_id ? ['bg' => '#f3f4f6', 'fg' => '#4b5563'] : ['bg' => '#fef2f2', 'fg' => '#dc2626']),
                        'icon' => \Filament\Support\generate_icon_html(Heroicon::OutlinedCalendarDays)?->toHtml()],
                    title: fn (BookingClosure $record) => filled($record->note) ? $record->note : self::period($record),
                    meta: fn (BookingClosure $record) => self::period($record).' · '.($record->resource?->name ?? $t('everyone')),
                ),
                TextColumn::make('from_date')->label($t('period'))->sortable()->weight('medium')
                    ->formatStateUsing(fn (BookingClosure $record) => self::period($record))
                    ->description(fn (BookingClosure $record) => trans_choice('reservations::admin.closures.days_count', $record->from_date->diffInDays($record->to_date) + 1, ['count' => $record->from_date->diffInDays($record->to_date) + 1]))->extraCellAttributes(['data-mobile' => 'hidden']),
                TextColumn::make('booking_resource_id')->label($t('resource'))
                    ->state(fn (BookingClosure $record) => $record->booking_resource_id ?? 0)
                    ->formatStateUsing(fn (BookingClosure $record) => new HtmlString($record->resource
                        ? '<span class="admin-resource-dot is-strong" style="--dot: '.e(StaffResource::colors()[$record->booking_resource_id] ?? '#64748b').'">'.e($record->resource->name).'</span>'
                        : '<span class="admin-pill is-danger">'.e($t('everyone')).'</span>'))->extraCellAttributes(['data-mobile' => 'hidden']),
                TextColumn::make('note')->label($t('note'))->placeholder('—')->extraCellAttributes(['data-mobile' => 'hidden']),
            ])
            ->defaultSort('from_date', 'desc')
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    DeleteAction::make(),
                ])->icon(Heroicon::EllipsisHorizontal)->color('gray'),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageClosures::route('/')];
    }

    /** V menu pod položkou „BookingResource“ (zobrazí sa po jej otvorení), aby bolo hlavné menu krátke. */
    public static function getNavigationParentItem(): ?string
    {
        return BookingResource::getNavigationLabel();
    }
}
