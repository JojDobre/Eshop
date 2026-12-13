{{-- Rýchly výber obdobia (Tento mesiac, Minulý mesiac, …); aktívna predvoľba je zvýraznená. --}}
@php($active = $this->activePeriod())
<p class="admin-period-label">{{ __('admin.period.label') }}</p>
<div class="admin-period-presets" role="group" aria-label="{{ __('admin.period.label') }}">
    @foreach (array_keys($this->periodPresets()) as $key)
        <button type="button" wire:click="applyPeriod('{{ $key }}')" @class(['admin-period-preset', 'is-active' => $active === $key]) aria-pressed="{{ $active === $key ? 'true' : 'false' }}">
            {{ __('admin.period.'.$key) }}
        </button>
    @endforeach
</div>
