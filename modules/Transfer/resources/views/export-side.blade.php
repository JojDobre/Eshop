{{-- Uložené šablóny exportu: stiahnutie jedným klikom, zmazanie a uloženie aktuálneho nastavenia. --}}
<x-filament::section :heading="__('transfer::admin.export.templates')" :description="__('transfer::admin.export.templates_help')">
    <div class="admin-template-list">
        @forelse ($this->templates as $template)
            <div class="admin-template">
                <span class="admin-template-icon">{{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedDocumentText) }}</span>
                <span class="admin-template-text">
                    <strong>{{ $template->name }}</strong>
                    <small>{{ strtoupper($template->config['format'] ?? 'csv') }} · {{ __('transfer::admin.export.schedules.'.$template->schedule) }}@if ($template->email) · {{ $template->email }}@endif</small>
                </span>
                <x-filament::icon-button icon="heroicon-o-arrow-down-tray" color="gray" size="sm" :label="__('transfer::admin.export.download')" wire:click="runTemplate({{ $template->id }})" />
                <x-filament::icon-button icon="heroicon-o-trash" color="gray" size="sm" :label="__('transfer::admin.export.delete')" wire:click="deleteTemplate({{ $template->id }})" wire:confirm="{{ __('transfer::admin.export.delete_confirm') }}" />
            </div>
        @empty
            <p class="admin-muted-text">{{ __('transfer::admin.export.no_templates') }}</p>
        @endforelse
    </div>
    <div class="admin-summary-action">{{ $this->saveTemplateAction }}</div>
</x-filament::section>
