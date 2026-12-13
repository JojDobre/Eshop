{{-- Záložka „Preklady“ detailu: jazyky obchodu so stavom prekladu a prepnutím formulára do daného jazyka. --}}
@php
    $rows = method_exists($this, 'translationTabState') ? $this->translationTabState() : [];
@endphp
<x-filament::section :heading="__('admin.translations.section')" :description="__('admin.translations.tab_help')" class="admin-rows admin-tr-tab">
    @foreach ($rows as $row)
        <div class="admin-tr-tab-row">
            <span class="admin-tr-tab-lang">
                <b>{{ $row['label'] }}</b>
                <span>{{ strtoupper($row['locale']) }}</span>
            </span>
            @if ($row['default'])
                <span class="admin-pill is-gray"><i></i>{{ __('admin.translations.default_language') }}</span>
            @elseif ($row['missing'])
                <span class="admin-pill is-warning"><i></i>{{ __('admin.translations.missing_short') }}</span>
            @elseif ($row['review'])
                <span class="admin-pill is-warning"><i></i>{{ __('admin.translations.needs_review') }}</span>
            @else
                <span class="admin-pill is-success"><i></i>{{ __('admin.translations.done') }}</span>
            @endif
            @if ($row['current'])
                <span class="admin-tr-tab-current">{{ __('admin.translations.editing') }}</span>
            @else
                <x-filament::button color="gray" size="sm" outlined wire:click="switchEditingLocale('{{ $row['locale'] }}')">
                    {{ __('admin.translations.edit') }}
                </x-filament::button>
            @endif
        </div>
    @endforeach
</x-filament::section>
