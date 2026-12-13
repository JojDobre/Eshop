{{-- Dlaždica „Nahrajte súbory“ ako prvá v mriežke knižnice (F-Subory). Presunie sa do mriežky; po prekreslení sa vloží znova. --}}
<button
    type="button"
    class="admin-upload-tile admin-mobile-hidden"
    wire:click="mountAction('upload')"
    x-data
    x-init="$nextTick(() => { const grid = $el.closest('.fi-ta')?.querySelector('.fi-ta-content-grid'); grid?.prepend($el) })"
>
    {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedArrowUpTray) }}
    <strong>{{ __('admin.media.upload_tile') }}</strong>
    <small>{{ __('admin.media.upload_tile_help') }}</small>
</button>
