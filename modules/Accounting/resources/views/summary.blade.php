{{-- Súhrn exportu: počty a súčty dokladov za obdobie a tlačidlo na stiahnutie. --}}
@php
    $summary = $this->summary();
    $documents = (array) ($this->data['documents'] ?? []);
    $currency = $summary['currency'] ?? app(\App\Settings\GeneralSettings::class)->default_currency;
    $count = collect($documents)->sum(fn ($key) => $summary[$key]['count'] ?? 0);
    $total = collect(['invoices', 'credit_notes'])->filter(fn ($key) => in_array($key, $documents, true))->sum(fn ($key) => $summary[$key]['total'] ?? 0);
    $recent = $this->recentExports();
@endphp
<div class="admin-side-stack">
<x-filament::section :heading="__('accounting::admin.summary_title', ['period' => $this->periodLabel()])"
    :description="trans_choice('accounting::admin.summary_count', $count, ['count' => $count])">
    <dl class="admin-summary-rows">
        @foreach (['invoices', 'credit_notes', 'orders'] as $key)
            @if (in_array($key, $documents, true))
                <div>
                    <dt>{{ __('accounting::admin.'.$key) }}</dt>
                    <dd>{{ $summary[$key]['count'] ?? 0 }}@if ($key !== 'orders') · {{ \App\Core\Support\Price::format($summary[$key]['total'] ?? 0, $currency) }}@endif</dd>
                </div>
            @endif
        @endforeach
        <div class="is-total">
            <dt>{{ __('accounting::admin.total') }}</dt>
            <dd>{{ \App\Core\Support\Price::format($total, $currency) }}</dd>
        </div>
    </dl>
    <div class="admin-summary-action">{{ $this->downloadAction }}</div>
    <p class="admin-muted-text admin-summary-note">{{ __('accounting::admin.verify_note') }}</p>
</x-filament::section>

@if ($recent !== [])
    {{-- F-UctovneExporty: „Naposledy stiahnuté“ – kliknutím sa export stiahne znova. --}}
    <x-filament::section :heading="__('accounting::admin.recent')">
        <ul class="admin-recent-exports">
            @foreach ($recent as $export)
                <li>
                    <button type="button" wire:click="downloadAgain({{ $export['id'] }})">
                        {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedDocument) }}
                        <span>{{ $export['label'] }}</span>
                        <small>{{ $export['date'] }}</small>
                    </button>
                </li>
            @endforeach
        </ul>
    </x-filament::section>
@endif
</div>
