{{-- Výkaz obalov: obdobie hore, výsledok s pruhmi vľavo, vysvetlenie a obal zásielky vpravo. --}}
@php
    $colors = ['paper' => '#d97706', 'plastic' => '#2563eb', 'glass' => '#0891b2', 'metal' => '#64748b', 'aluminium' => '#94a3b8', 'wood' => '#a16207', 'composite' => '#9333ea', 'other' => '#6b7280'];
    $kg = fn (int $grams) => number_format($grams / 1000, 3, ',', ' ');
@endphp
<x-filament-panels::page>
    {{ $this->form }}

    <div class="admin-report-layout">
        @if ($report = $this->report)
            @php
                $max = max(1, ...array_column($report['materials'], 'total'));
                $sum = fn (string $key) => array_sum(array_column($report['materials'], $key));
            @endphp
            <section class="admin-report-card admin-epr-card">
                <header class="admin-report-head">
                    <div>
                        <h2>{{ __('epr::admin.result_for', ['period' => $this->periodLabel()]) }}</h2>
                        <p>
                            {{ trans_choice('epr::admin.orders_count', $report['orders'], ['count' => $report['orders']]) }}
                            <span class="admin-mobile-only">· {{ __('epr::admin.total_short', ['kg' => number_format($sum('total') / 1000, 2, ',', ' ')]) }}</span>
                            @if ($this->missingPackaging > 0)
                                · <span class="admin-text-warning">{{ trans_choice('epr::admin.missing_packaging', $this->missingPackaging, ['count' => $this->missingPackaging]) }}</span>
                            @endif
                        </p>
                    </div>
                    {{ $this->downloadAction }}
                </header>
                <div class="admin-report-table-wrap">
                    <table class="admin-report-table">
                        <thead>
                            <tr>
                                <th>{{ __('epr::admin.material') }}</th>
                                <th class="is-num">{{ __('epr::admin.products_kg') }}</th>
                                <th class="is-num">{{ __('epr::admin.shipments_kg') }}</th>
                                <th class="is-num">{{ __('epr::admin.total_kg') }}</th>
                                <th class="is-bar" aria-hidden="true"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($report['materials'] as $material => $values)
                                <tr>
                                    <td><span class="admin-report-dot" style="background: {{ $colors[$material] ?? '#6b7280' }}"></span>{{ __('epr::admin.materials.'.$material) }}</td>
                                    <td @class(['is-num', 'is-zero' => $values['products'] === 0])>{{ $kg($values['products']) }}</td>
                                    <td @class(['is-num', 'is-zero' => $values['shipments'] === 0])>{{ $kg($values['shipments']) }}</td>
                                    <td class="is-num is-strong">{{ $kg($values['total']) }}<span class="admin-mobile-only"> kg</span></td>
                                    <td class="is-bar" aria-hidden="true">
                                        <span class="admin-report-bar"><i style="width: {{ round($values['total'] / $max * 100, 1) }}%; background: {{ $colors[$material] ?? '#6b7280' }}"></i></span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <td>{{ __('epr::admin.total') }}</td>
                                <td class="is-num">{{ $kg($sum('products')) }}</td>
                                <td class="is-num">{{ $kg($sum('shipments')) }}</td>
                                <td class="is-num">{{ $kg($sum('total')) }}</td>
                                <td class="is-bar"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>
        @endif

        <div class="admin-report-side">
            <div class="admin-notice is-violet">
                {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedInformationCircle) }}
                <p>{{ __('epr::admin.help') }}</p>
            </div>

            <x-filament::section :heading="__('epr::admin.shipment')" :description="__('epr::admin.shipment_help')">
                <form wire:submit="saveShipment" class="admin-shipment-form">
                    @foreach (\Modules\Epr\Packaging::MATERIALS as $material)
                        <label>
                            <span>{{ __('epr::admin.materials.'.$material) }}</span>
                            <x-filament::input.wrapper suffix="g">
                                <x-filament::input type="number" min="0" step="any" inputmode="decimal" wire:model="shipment.{{ $material }}" placeholder="0" />
                            </x-filament::input.wrapper>
                        </label>
                    @endforeach
                    <div>
                        <x-filament::button type="submit" color="gray">{{ __('epr::admin.save') }}</x-filament::button>
                    </div>
                </form>
            </x-filament::section>
        </div>
    </div>
</x-filament-panels::page>
