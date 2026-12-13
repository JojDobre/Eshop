@php
    $t = fn (string $key, array $replace = []) => __('translator::admin.bulk.'.$key, $replace);
    $locales = app(\App\Core\Content\ShopLocales::class);
    $pending = $this->pendingCount();
@endphp
<x-filament-panels::page>
    @unless ($this->isConfigured())
        <div class="admin-notice is-warning">{{ $t('not_configured') }}</div>
    @endunless

    <div class="admin-report-layout">
        <div>{{ $this->form }}</div>

        <div class="admin-report-side">
            <x-filament::section :heading="$t('estimate_heading')" class="admin-translate-estimate">
                @if ($estimate)
                    <p class="admin-big-number">{{ number_format($estimate['characters'], 0, ',', ' ') }} <small>{{ $t('characters_unit') }}</small></p>
                    <p class="admin-muted-text">{{ $t('estimate_records', ['records' => $estimate['records'], 'locale' => $locales->label($data['locale'] ?? '')]) }}</p>
                    @if (($remaining = $this->remaining()) !== null)
                        <p class="admin-muted-text">{{ $t('remaining', ['remaining' => number_format($remaining, 0, ',', ' ')]) }}</p>
                    @endif
                @else
                    <p class="admin-muted-text">{{ $t('start_confirm_unknown') }}</p>
                @endif
                <div class="admin-translate-start" style="margin-top: 1rem;">{{ $this->startAction }}</div>
            </x-filament::section>

            {{-- Kým je stránka otvorená, preklad beží po dávkach každé 3 sekundy. --}}
            <div class="admin-translate-progress" @if ($pending > 0) wire:poll.3s="processBatch" @endif>
                <x-filament::section :heading="$t('progress')">
                    <p class="admin-muted-text">{{ $pending > 0 ? $t('pending', ['count' => $pending]) : $t('idle') }}</p>
                    @if ($error = $this->lastError())
                        <p class="admin-text-danger" style="margin-top: 0.5rem; font-size: 0.75rem;">{{ $error }}</p>
                    @endif
                </x-filament::section>
            </div>

            <div class="admin-notice is-info admin-mobile-hidden">{{ $t('review_notice') }}</div>
        </div>
    </div>

    <x-filament-actions::modals />
</x-filament-panels::page>
