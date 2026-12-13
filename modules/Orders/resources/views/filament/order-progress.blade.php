{{-- Priebeh objednávky: kroky ako pruhy, pod každým kedy a kto ho urobil. --}}
@php
    /** @var \Modules\Orders\Models\Order $order */
    $order = $getRecord();
    $steps = \Modules\Orders\OrderFlow::steps($order);
    $current = array_search($order->status, $steps, true);
    $next = \Modules\Orders\OrderFlow::next($order);
    $format = fn ($date) => \App\Filament\Tables\AdminColumns::relativeDay($date).' '.$date->format('H:i');
    // Kedy objednávka prešla do daného stavu (posledná zmena na ten stav).
    $reached = $order->history
        ->where('type', \Modules\Orders\Models\OrderHistoryEntry::STATUS)
        ->keyBy(fn ($entry) => $entry->data['to'] ?? '');
@endphp
@if ($order->isCancelled())
    <p class="admin-order-summary-cancelled">{{ __('orders::admin.flow.cancelled') }}</p>
@else
    {{-- Mobil (F-M-Objednavka): pruhy bez popisov, pod nimi „Krok 3 z 5“ a ďalší krok. --}}
    <div class="admin-progress-compact admin-mobile-only">
        <div class="admin-progress-compact-bars">
            @foreach ($steps as $index => $step)
                <span @class(['is-done' => $current !== false && ($index < $current || ($index === $current && $index === count($steps) - 1)), 'is-current' => $index === $current && $index !== count($steps) - 1])></span>
            @endforeach
        </div>
        <div class="admin-progress-compact-text">
            <span>{{ __('orders::admin.flow.step', ['current' => $current === false ? 0 : $current + 1, 'total' => count($steps)]) }}</span>
            @if ($next)
                <span>{{ __('orders::admin.flow.then', ['status' => mb_strtolower($next->getLabel())]) }}</span>
            @endif
        </div>
    </div>
    <ol class="admin-progress admin-mobile-hidden" aria-label="{{ __('orders::admin.flow.label') }}">
        @foreach ($steps as $index => $step)
            @php
                $done = $current !== false && $index < $current;
                $isCurrent = $index === $current;
                $entry = $index === 0 ? null : $reached->get($step->value);
                $note = match (true) {
                    $index === 0 => $format($order->created_at),
                    $entry !== null && ($done || $isCurrent) => ($isCurrent ? __('orders::admin.flow.since', ['time' => $format($entry->created_at)]) : $format($entry->created_at))
                        .($entry->user ? ' · '.$entry->user->name : ''),
                    default => null,
                };
            @endphp
            <li @class(['is-done' => $done || ($isCurrent && $index === count($steps) - 1), 'is-current' => $isCurrent && $index !== count($steps) - 1])>
                <span class="admin-progress-bar"></span>
                <span class="admin-progress-label">{{ $step->getLabel() }}</span>
                @if ($note)
                    <span class="admin-progress-note">{{ $note }}</span>
                @endif
            </li>
        @endforeach
    </ol>
@endif
