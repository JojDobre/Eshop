{{-- Tržby po dňoch: stĺpce v pomere k najlepšiemu dňu, dnešok vo farbe obchodu. --}}
@php($data = $this->data())
<x-filament-widgets::widget class="admin-dash-card admin-dash-chart">
    <section class="admin-card">
        <header class="admin-card-head">
            <h2 class="admin-card-title">{{ __('orders::admin.dashboard.sales_days', ['days' => $this->days]) }}</h2>
            <span class="admin-card-total">{{ $data['total'] }}</span>
        </header>
        <div class="admin-bars-ctn">
            <div @class(['admin-bars', 'is-dense' => ! $data['show_labels']])>
                @foreach ($data['bars'] as $bar)
                    <div class="admin-bar" title="{{ $bar['title'] }}">
                        <span class="admin-bar-fill {{ $bar['today'] ? 'is-today' : '' }}" style="height: {{ $bar['height'] }}%"></span>
                        @if ($data['show_labels'])
                            <span class="admin-bar-label">{{ $bar['label'] }}</span>
                        @endif
                    </div>
                @endforeach
            </div>
            <div class="admin-seg" role="group" aria-label="{{ __('orders::admin.dashboard.period') }}">
                @foreach (\Modules\Orders\Filament\Widgets\SalesChart::PERIODS as $days)
                    <button type="button" wire:click="setDays({{ $days }})" @class(['is-on' => $this->days === $days]) aria-pressed="{{ $this->days === $days ? 'true' : 'false' }}">{{ __('orders::admin.dashboard.days_short', ['days' => $days]) }}</button>
                @endforeach
            </div>
        </div>
    </section>
</x-filament-widgets::widget>
