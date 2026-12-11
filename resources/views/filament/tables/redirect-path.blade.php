{{-- Presmerovanie v zozname: stará adresa (so štítkom Automatické) a pod ňou nová. --}}
@php
    /** @var \App\Models\Redirect $redirect */
    $redirect = $getRecord();
@endphp
<div class="admin-redirect">
    <div class="admin-redirect-from">
        <code>{{ $redirect->from_path }}</code>
        @if ($redirect->is_automatic)
            <span class="admin-chip">{{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedArrowPath) }}{{ __('admin.redirects.automatic') }}</span>
        @endif
    </div>
    <div class="admin-redirect-to">
        {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedArrowRight) }}
        <code>{{ $redirect->to_url }}</code>
    </div>
</div>
