<?php

namespace Modules\Reservations\Filament\Resources\Closures\Pages;

use App\Filament\Concerns\HasSidePanel;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\View;
use Illuminate\Support\Carbon;
use Modules\Reservations\Filament\Resources\Closures\ClosureResource;
use Modules\Reservations\Models\BookingClosure;

class ManageClosures extends ManageRecords
{
    use HasSidePanel;

    protected static string $resource = ClosureResource::class;

    /** Zobrazený mesiac kalendára pod tabuľkou (RRRR-MM). */
    public string $calendarMonth = '';

    public function mount(): void
    {
        parent::mount();

        $this->calendarMonth = now()->format('Y-m');
    }

    protected function getHeaderActions(): array
    {
        return [$this->panelCreateAction()];
    }

    public function getSubheading(): ?string
    {
        return __('reservations::admin.closures.subheading');
    }

    protected function panelName(): string
    {
        return 'booking_closure';
    }

    protected function panelMainAfter(): array
    {
        return [View::make('reservations::admin.closures-calendar')];
    }

    public function shiftCalendar(int $months): void
    {
        $this->calendarMonth = $this->calendarStart()->addMonthsNoOverflow($months)->format('Y-m');
    }

    public function calendarStart(): Carbon
    {
        return rescue(fn () => Carbon::createFromFormat('Y-m-d', $this->calendarMonth.'-01')->startOfDay(), now()->startOfMonth(), false);
    }

    /**
     * Týždne mesiaca (od pondelka) s voľnom v jednotlivých dňoch.
     *
     * @return list<list<array{date: Carbon, inMonth: bool, closures: list<BookingClosure>}>>
     */
    public function calendarWeeks(): array
    {
        $month = $this->calendarStart();
        $from = $month->copy()->startOfWeek(Carbon::MONDAY);
        $to = $month->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        $closures = BookingClosure::query()->with('resource')
            ->whereDate('from_date', '<=', $to)->whereDate('to_date', '>=', $from)
            ->orderBy('from_date')->get();

        $weeks = [];
        for ($day = $from->copy(); $day <= $to; $day->addDay()) {
            $weeks[intdiv($from->diffInDays($day), 7)][] = [
                'date' => $day->copy(),
                'inMonth' => $day->month === $month->month,
                'closures' => $closures->filter(fn (BookingClosure $c) => $day->between($c->from_date->copy()->startOfDay(), $c->to_date->copy()->endOfDay()))->values()->all(),
            ];
        }

        return array_values($weeks);
    }
}
