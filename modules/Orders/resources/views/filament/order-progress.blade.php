{{-- Priebeh objednávky: kroky ako pruhy, pod každým kedy a kto ho urobil. --}}
@php
    /** @var \Modules\Orders\Models\Order $order */
    $order = $getRecord();
    $steps = \Modules\Orders\OrderFlow::steps($order);
    $current = array_search($order->status, $steps, true);
    $format = fn ($date) => \App\Filament\Tables\AdminColumns::relativeDay($date).' '.$date->format('H:i');
    // Kedy objednávka prešla do daného stavu (posledná zmena na ten stav).
    $reached = $order->history
        ->where('type', \Modules\Orders\Models\OrderHistoryEntry::STATUS)
        ->keyBy(fn ($entry) => $entry->data['to'] ?? '');
@endphp
@if ($order->isCancelled())
    <p class="admin-order-summary-cancelled">{{ __('orders::admin.flow.cancelled') }}</p>
@else
    <ol class="admin-progress" aria-label="{{ __('orders::admin.flow.label') }}">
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
