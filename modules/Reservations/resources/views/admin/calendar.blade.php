@php
    $t = fn ($key, array $replace = []) => __('reservations::admin.'.$key, $replace);
    $hourHeight = 3; // rem na hodinu
    $minutes = fn ($time) => $time->hour * 60 + $time->minute;
    $url = fn ($booking) => \Modules\Reservations\Filament\Resources\Bookings\BookingResource::getUrl('index', ['tableSearch' => $booking->number]);
    $colorOf = fn ($booking) => $colors[$booking->booking_resource_id] ?? '#64748b';
@endphp
<x-filament-panels::page>
    {{-- Telefón (F-M-RezKalendar): zamestnanci ako štítky, pás dní týždňa a rezervácie zvoleného dňa. --}}
    <div class="admin-agenda admin-mobile-only">
        <div class="admin-agenda-chips">
            <button type="button" @class(['is-active' => ! $resource]) wire:click="$set('resource', null)">{{ $t('all_short') }}</button>
            @foreach ($resources as $id => $name)
                <button type="button" @class(['is-active' => (int) $resource === $id]) wire:click="$set('resource', {{ $id }})"><i style="background: {{ $colors[$id] ?? '#64748b' }}"></i>{{ $name }}</button>
            @endforeach
        </div>
        <div class="admin-agenda-week">
            <div class="admin-agenda-week-head">
                <strong>{{ \Illuminate\Support\Str::ucfirst($agenda['day']->translatedFormat('F Y')) }}</strong>
                <x-filament::icon-button color="gray" :icon="\Filament\Support\Icons\Heroicon::ChevronLeft" wire:click="moveWeek(-1)" :label="$t('previous')" />
                <x-filament::icon-button color="gray" :icon="\Filament\Support\Icons\Heroicon::ChevronRight" wire:click="moveWeek(1)" :label="$t('next')" />
            </div>
            <div class="admin-agenda-days">
                @foreach ($agenda['week'] as $entry)
                    <button type="button" @class(['is-active' => $entry['date']->isSameDay($agenda['day']), 'is-today' => $entry['date']->isToday()]) wire:click="selectDay('{{ $entry['date']->toDateString() }}')">
                        <small>{{ mb_substr($t('days.'.$entry['date']->dayOfWeekIso), 0, 2) }}</small>
                        <strong>{{ $entry['date']->day }}</strong>
                        <i @class(['is-on' => $entry['has']])></i>
                    </button>
                @endforeach
            </div>
        </div>
        <div class="admin-agenda-day-head">
            <span>{{ $t('days.'.$agenda['day']->dayOfWeekIso) }} {{ $agenda['day']->format('j. n.') }}</span>
            <span>{{ trans_choice('reservations::admin.bookings_count', $agenda['items']->count(), ['count' => $agenda['items']->count()]) }}</span>
        </div>
        @isset($closed[$agenda['day']->toDateString()])
            <p class="admin-agenda-closed">{{ $closed[$agenda['day']->toDateString()] }}</p>
        @endisset
        @forelse ($agenda['items'] as $booking)
            <a href="{{ $url($booking) }}" class="admin-agenda-item" style="--event: {{ $colorOf($booking) }}">
                <span class="admin-agenda-time">
                    @if ($booking->product_id)
                        <strong>{{ $t('all_day') }}</strong>
                    @else
                        <strong>{{ $booking->starts_at->format('G:i') }}</strong><small>{{ $booking->ends_at->format('G:i') }}</small>
                    @endif
                </span>
                <span class="admin-agenda-text">
                    <strong>{{ $booking->title() }}</strong>
                    <small>{{ $booking->customer_name }}</small>
                    @if ($booking->resource)
                        <span class="admin-agenda-resource"><i></i>{{ $booking->resource->name }}</span>
                    @endif
                </span>
                {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::ChevronRight, attributes: new \Illuminate\View\ComponentAttributeBag(['class' => 'admin-agenda-chevron'])) }}
            </a>
        @empty
            <p class="admin-agenda-empty">{{ $t('no_bookings_day') }}</p>
        @endforelse
        @if ($agenda['free'])
            <a href="{{ $agenda['free']['url'] }}" class="admin-agenda-free">
                <span class="admin-agenda-time"><strong>{{ $agenda['free']['start']->format('G:i') }}</strong><small>{{ $agenda['free']['end']->format('G:i') }}</small></span>
                <span class="admin-agenda-free-label">{{ $t('free_slot') }}</span>
                <span class="admin-agenda-free-add">{{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::Plus) }}{{ $t('add_short') }}</span>
            </a>
        @endif
    </div>

    <div class="admin-calendar admin-mobile-hidden">
        <div class="admin-calendar-toolbar">
            <x-filament::icon-button color="gray" :icon="\Filament\Support\Icons\Heroicon::ChevronLeft" wire:click="move(-1)" :label="$t('previous')" />
            <x-filament::button color="gray" size="sm" wire:click="today">{{ $t('today') }}</x-filament::button>
            <x-filament::icon-button color="gray" :icon="\Filament\Support\Icons\Heroicon::ChevronRight" wire:click="move(1)" :label="$t('next')" />
            <strong>{{ $label }}</strong>
            <div class="admin-calendar-toolbar-end">
                <select wire:model.live="resource" class="admin-calendar-select" aria-label="{{ $t('resource') }}">
                    <option value="">{{ $t('all_resources') }}</option>
                    @foreach ($resources as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
                <div class="admin-segmented">
                    @foreach (['day', 'week', 'month'] as $view)
                        <button type="button" @class(['is-active' => $mode === $view]) wire:click="$set('mode', '{{ $view }}')">{{ $t('views.'.$view) }}</button>
                    @endforeach
                </div>
            </div>
        </div>

        @if ($mode === 'month')
            <div class="admin-calendar-month">
                @foreach (array_slice($days, 0, 7) as $day)
                    <div class="admin-calendar-month-head">{{ mb_substr($t('days.'.$day->dayOfWeekIso), 0, 2) }}</div>
                @endforeach
                @foreach ($days as $day)
                    @php $key = $day->toDateString(); @endphp
                    <div @class(['admin-calendar-month-day', 'is-other' => $day->month !== $month, 'is-today' => $day->isToday(), 'is-closed' => isset($closed[$key])])>
                        <span class="admin-calendar-month-date">{{ $day->day }}</span>
                        @foreach ($byDay[$key]->take(3) as $booking)
                            <a href="{{ $url($booking) }}" class="admin-calendar-chip" style="--event: {{ $colorOf($booking) }}">{{ $booking->product_id ? '' : $booking->starts_at->format('H:i') }} {{ $booking->title() }}</a>
                        @endforeach
                        @if ($byDay[$key]->count() > 3)
                            <span class="admin-calendar-more">+{{ $byDay[$key]->count() - 3 }}</span>
                        @endif
                    </div>
                @endforeach
            </div>
        @else
            <div class="admin-calendar-grid" style="--days: {{ count($days) }}; --hour: {{ $hourHeight }}rem; --hours: {{ $toHour - $fromHour }}">
                <div class="admin-calendar-corner"></div>
                @foreach ($days as $day)
                    <div @class(['admin-calendar-day-head', 'is-today' => $day->isToday()])>{{ mb_substr($t('days.'.$day->dayOfWeekIso), 0, 2) }} {{ $day->format('j.') }}</div>
                @endforeach

                <div class="admin-calendar-hours">
                    @for ($hour = $fromHour; $hour < $toHour; $hour++)
                        <span>{{ $hour }}:00</span>
                    @endfor
                </div>
                @foreach ($days as $day)
                    @php $key = $day->toDateString(); @endphp
                    <div @class(['admin-calendar-col', 'is-closed' => isset($closed[$key])])>
                        @isset($closed[$key])
                            <span class="admin-calendar-closed">{{ $closed[$key] }}</span>
                        @endisset
                        @foreach ($byDay[$key] as $booking)
                            @if ($booking->product_id)
                                <a href="{{ $url($booking) }}" class="admin-calendar-chip is-allday" style="--event: {{ $colorOf($booking) }}">{{ $booking->title() }}</a>
                            @else
                                @php
                                    $start = max($minutes($booking->starts_at->isSameDay($day) ? $booking->starts_at : $day->copy()->startOfDay()), $fromHour * 60);
                                    $end = min($booking->ends_at->isSameDay($day) ? $minutes($booking->ends_at) : 24 * 60, $toHour * 60);
                                    [$lane, $laneCount] = $lanes[$key][$booking->id] ?? [0, 1];
                                @endphp
                                <a href="{{ $url($booking) }}" @class(['admin-calendar-event', 'is-pending' => $booking->status === \Modules\Reservations\Models\Booking::PENDING])
                                    style="--event: {{ $colorOf($booking) }}; top: {{ ($start - $fromHour * 60) / 60 * $hourHeight }}rem; height: {{ max(($end - $start) / 60 * $hourHeight, 1.25) }}rem; left: calc({{ $lane }} * 100% / {{ $laneCount }}); width: calc(100% / {{ $laneCount }} - 2px);"
                                    title="{{ $booking->starts_at->format('H:i') }}–{{ $booking->ends_at->format('H:i') }} {{ $booking->title() }} · {{ $booking->customer_name }}">
                                    <strong>{{ $booking->title() }}</strong>
                                    <span>{{ $booking->customer_name }}</span>
                                </a>
                            @endif
                        @endforeach
                        @if ($day->isToday() && now()->hour >= $fromHour && now()->hour < $toHour)
                            <span class="admin-calendar-now" style="top: {{ ($minutes(now()) - $fromHour * 60) / 60 * $hourHeight }}rem"></span>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        <div class="admin-calendar-legend">
            @foreach ($resources as $id => $name)
                <span><i style="background: {{ $colors[$id] ?? '#64748b' }}"></i>{{ $name }}</span>
            @endforeach
            <span class="admin-calendar-legend-end"><i class="is-closed"></i>{{ $t('closed') }}</span>
            <span><i class="is-pending"></i>{{ __('reservations::admin.statuses.pending') }}</span>
        </div>
    </div>
</x-filament-panels::page>
