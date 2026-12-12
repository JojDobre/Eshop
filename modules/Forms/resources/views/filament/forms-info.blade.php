{{-- Rada pod zoznamom formulárov: formulár sa v obchode zobrazí blokom Formulár. --}}
<div class="admin-list-info">
    <span class="admin-thumb is-violet">{{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedSquare3Stack3d) }}</span>
    <div class="admin-list-info-text">
        <p class="admin-list-info-title">{{ __('forms::admin.info_title') }}</p>
        <p>{{ __('forms::admin.info_text') }}</p>
    </div>
    @if ($contactUrl)
        <x-filament::button tag="a" :href="$contactUrl" color="gray" outlined size="sm">{{ __('forms::admin.info_contact') }}</x-filament::button>
    @endif
</div>
