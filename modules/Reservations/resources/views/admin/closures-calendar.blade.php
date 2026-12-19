{{-- Mesačný kalendár voľna pod tabuľkou; klik na voľno ho otvorí v bočnom paneli. --}}
@php
    $page = $getLivewire();
    $month = $page->calendarStart();
    $colors = \Modules\Reservations\Models\BookingResource::colors();
@endphp
<section class="admin-closure-cal">
    <header class="admin-closure-cal-head">
        <h3>{{ \Illuminate\Support\Str::ucfirst($month->locale(app()->getLocale())->isoFormat('MMMM YYYY')) }}</h3>
        <div class="admin-closure-cal-nav">
            <button type="button" wire:click="shiftCalendar(-1)" aria-label="{{ __('filament::components/pagination.actions.previous.label') }}">
                {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::ChevronLeft) }}
            </button>
            <button type="button" wire:click="shiftCalendar(1)" aria-label="{{ __('filament::components/pagination.actions.next.label') }}">
                {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::ChevronRight) }}
            </button>
        </div>
    </header>
    <div class="admin-closure-cal-grid">
        @foreach (range(0, 6) as $i)
            <div class="admin-closure-cal-dow">{{ \Illuminate\Support\Str::ucfirst(now()->locale(app()->getLocale())->startOfWeek(\Illuminate\Support\Carbon::MONDAY)->addDays($i)->isoFormat('dd')) }}</div>
        @endforeach
        @foreach ($page->calendarWeeks() as $week)
            @foreach ($week as $day)
                <div @class(['admin-closure-cal-day', 'is-out' => ! $day['inMonth'], 'is-closed' => $day['closures'] !== []])>
                    <span @class(['admin-closure-cal-num', 'is-today' => $day['date']->isToday()])>{{ $day['date']->day }}</span>
                    @foreach ($day['closures'] as $closure)
                        <button type="button" wire:click="editInPanel('{{ $closure->getKey() }}')"
                            @class(['admin-closure-cal-pill', 'is-resource' => $closure->resource])
                            @if ($closure->resource) style="--dot: {{ $colors[$closure->booking_resource_id] ?? '#64748b' }}" @endif
                            title="{{ $closure->resource?->name ?? __('reservations::admin.closures.everyone') }}{{ filled($closure->note) ? ' – '.$closure->note : '' }}">
                            {{ $closure->resource ? \Illuminate\Support\Str::before($closure->resource->name, ' ').(filled($closure->note) ? ' – '.$closure->note : '') : __('reservations::admin.closures.closed') }}
                        </button>
                    @endforeach
                </div>
            @endforeach
        @endforeach
    </div>
</section>
