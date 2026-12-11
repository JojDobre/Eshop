<?php

namespace Modules\Reservations\Filament\Pages;

use App\Filament\Settings\SettingsLinkAction;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;
use Modules\Reservations\Filament\ReservationsNav;
use Modules\Reservations\Filament\Resources\Bookings\BookingResource;
use Modules\Reservations\Models\Booking;
use Modules\Reservations\Models\BookingClosure;
use Modules\Reservations\Models\BookingResource as Resource;

/**
 * Kalendár rezervácií: deň, týždeň alebo mesiac, s filtrom zamestnanca či miestnosti.
 */
class ReservationCalendar extends Page
{
    use ReservationsNav;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendar;

    protected static ?int $navigationSort = 50;

    protected static ?string $slug = 'reservations/calendar';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'reservations::admin.calendar';

    #[Url]
    public string $mode = 'week';

    #[Url]
    public string $date = '';

    #[Url]
    public ?int $resource = null;

    public function mount(): void
    {
        $this->mode = in_array($this->mode, ['day', 'week', 'month'], true) ? $this->mode : 'week';
        $this->date = $this->current()->toDateString();
    }

    public static function getNavigationLabel(): string
    {
        return __('reservations::admin.calendar');
    }

    public function getTitle(): string
    {
        return __('reservations::admin.calendar');
    }

    public function getSubheading(): ?string
    {
        $count = Booking::query()->where('status', '!=', Booking::CANCELLED)
            ->whereBetween('starts_at', [today()->startOfWeek(), today()->endOfWeek()])->count();

        return trans_choice('reservations::admin.calendar_week_count', $count, ['count' => $count]);
    }

    protected function getHeaderActions(): array
    {
        return [
            SettingsLinkAction::make(ManageReservationSettings::class),
            Action::make('list')->label(BookingResource::getPluralModelLabel())->icon(Heroicon::OutlinedListBullet)->color('gray')->url(BookingResource::getUrl()),
            Action::make('book')->label(__('reservations::admin.book'))->icon(Heroicon::OutlinedPlus)->url(BookingResource::getUrl(parameters: ['action' => 'book'])),
        ];
    }

    public function getBreadcrumbs(): array
    {
        return [BookingResource::getUrl() => BookingResource::getPluralModelLabel(), __('reservations::admin.calendar')];
    }

    public function move(int $direction): void
    {
        $date = $this->current();
        $this->date = (match ($this->mode) {
            'day' => $date->addDays($direction),
            'week' => $date->addWeeks($direction),
            default => $date->addMonthsNoOverflow($direction),
        })->toDateString();
    }

    public function today(): void
    {
        $this->date = today()->toDateString();
    }

    private function current(): Carbon
    {
        try {
            return filled($this->date) ? Carbon::parse($this->date)->startOfDay() : today();
        } catch (\Throwable) {
            return today();
        }
    }

    /**
     * Zobrazené dni (mesiac začína pondelkom týždňa, v ktorom je prvý deň).
     *
     * @return list<Carbon>
     */
    private function days(): array
    {
        $date = $this->current();
        [$from, $to] = match ($this->mode) {
            'day' => [$date, $date],
            'week' => [$date->copy()->startOfWeek(), $date->copy()->endOfWeek()->startOfDay()],
            default => [$date->copy()->startOfMonth()->startOfWeek(), $date->copy()->endOfMonth()->endOfWeek()->startOfDay()],
        };

        $days = [];
        for ($day = $from->copy(); $day->lte($to); $day->addDay()) {
            $days[] = $day->copy();
        }

        return $days;
    }

    protected function getViewData(): array
    {
        $days = $this->days();
        $bookings = Booking::query()->with(['service', 'resource', 'product'])
            ->where('status', '!=', Booking::CANCELLED)
            ->where('starts_at', '<', end($days)->copy()->endOfDay())
            ->where('ends_at', '>', $days[0])
            ->when($this->resource, fn ($q) => $q->where('booking_resource_id', $this->resource))
            ->orderBy('starts_at')->get();

        $resources = Resource::query()->orderBy('position')->get(['id', 'name']);
        // Každý zamestnanec či miestnosť má vlastnú farbu (podľa poradia).
        $colors = $resources->values()->mapWithKeys(fn (Resource $resource, int $i) => [$resource->id => self::PALETTE[$i % count(self::PALETTE)]])->all();

        $byDay = collect($days)->mapWithKeys(fn (Carbon $day) => [$day->toDateString() => $bookings->filter(
            fn (Booking $b) => $b->starts_at->lt($day->copy()->endOfDay()) && $b->ends_at->gt($day)
        )->values()])->all();

        // Rozsah hodín mriežky: aspoň 8:00 – 19:00, rozšíri sa podľa rezervácií.
        $timed = $bookings->whereNull('product_id');
        $fromHour = min(8, (int) ($timed->min(fn (Booking $b) => $b->starts_at->hour) ?? 8));
        $toHour = max(19, (int) ($timed->max(fn (Booking $b) => $b->ends_at->minute > 0 ? $b->ends_at->hour + 1 : $b->ends_at->hour) ?? 19));

        return [
            'days' => $days,
            'month' => $this->current()->month,
            'byDay' => $byDay,
            'lanes' => collect($byDay)->map(fn ($items) => self::lanes($items->whereNull('product_id')->values()->all()))->all(),
            'closed' => $this->closedDays($days),
            'resources' => $resources->pluck('name', 'id')->all(),
            'colors' => $colors,
            'fromHour' => $fromHour,
            'toHour' => min(24, $toHour),
            'label' => $this->label(),
        ];
    }

    /** Farby zamestnancov a miestností v kalendári. */
    private const PALETTE = ['#4f46e5', '#db2777', '#16a34a', '#ea580c', '#0891b2', '#7c3aed', '#ca8a04'];

    /**
     * Rozdelí prekrývajúce sa rezervácie dňa do stĺpcov: [id => [stĺpec, počet stĺpcov]].
     *
     * @param  list<Booking>  $items
     * @return array<int, array{0: int, 1: int}>
     */
    private static function lanes(array $items): array
    {
        $result = [];
        $cluster = [];
        $laneEnds = [];
        $clusterEnd = null;

        $flush = function () use (&$cluster, &$laneEnds, &$result): void {
            foreach ($cluster as $id => $lane) {
                $result[$id] = [$lane, max(1, count($laneEnds))];
            }
            $cluster = [];
            $laneEnds = [];
        };

        foreach ($items as $booking) {
            if ($clusterEnd !== null && $booking->starts_at->gte($clusterEnd)) {
                $flush();
                $clusterEnd = null;
            }

            $lane = collect($laneEnds)->search(fn (Carbon $end) => $end->lte($booking->starts_at));
            $lane = $lane === false ? count($laneEnds) : $lane;
            $laneEnds[$lane] = $booking->ends_at;
            $cluster[$booking->id] = $lane;
            $clusterEnd = $clusterEnd === null || $booking->ends_at->gt($clusterEnd) ? $booking->ends_at : $clusterEnd;
        }

        $flush();

        return $result;
    }

    /**
     * Dni, keď je zatvorené (sviatok alebo dovolenka celej prevádzky, prípadne vybraného zamestnanca).
     *
     * @param  list<Carbon>  $days
     * @return array<string, string>
     */
    private function closedDays(array $days): array
    {
        $closures = BookingClosure::query()
            ->where('from_date', '<=', end($days)->toDateString())
            ->where('to_date', '>=', $days[0]->toDateString())
            ->where(fn ($q) => $q->whereNull('booking_resource_id')->when($this->resource, fn ($q) => $q->orWhere('booking_resource_id', $this->resource)))
            ->get();

        $closed = [];

        foreach ($days as $day) {
            $closure = $closures->first(fn (BookingClosure $c) => $c->from_date->lte($day) && $c->to_date->gte($day));

            if ($closure) {
                $closed[$day->toDateString()] = (string) ($closure->note ?: __('reservations::admin.closed'));
            }
        }

        return $closed;
    }

    private function label(): string
    {
        $date = $this->current()->locale(app()->getLocale());

        return match ($this->mode) {
            'day' => $date->isoFormat('dddd D. M. YYYY'),
            'week' => $date->copy()->startOfWeek()->format('j. n.').' – '.$date->copy()->endOfWeek()->format('j. n. Y'),
            default => $date->isoFormat('MMMM YYYY'),
        };
    }
}
