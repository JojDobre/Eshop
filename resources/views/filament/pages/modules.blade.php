<x-filament-panels::page>
    @if ($this->isSafeMode())
        <div role="alert" class="admin-notice is-warning">{{ __('admin.modules.safe_mode') }}</div>
    @endif

    @include('filament.pages.partials.modules-tabs', ['class' => 'admin-mobile-hidden'])

    {{ $this->table }}
</x-filament-panels::page>
