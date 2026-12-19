{{-- Náhľad hlavnej farby: ikona obchodu, tlačidlo a odkaz (mení sa hneď pri výbere vzorky). --}}
<div class="admin-brand-preview" x-data="{ color: $wire.$entangle('data.primary_color') }" x-bind:style="{ '--brand': color || '#4f46e5' }">
    <div class="admin-brand-preview-head">
        <span class="admin-brand-preview-mark">{{ $initial }}</span>
        <strong>{{ __('admin.settings.branding.preview') }}</strong>
    </div>
    <div class="admin-brand-preview-body">
        <span class="admin-brand-preview-button">{{ __('admin.settings.branding.preview_button') }}</span>
        <span class="admin-brand-preview-link">{{ __('admin.settings.branding.preview_link') }}</span>
    </div>
</div>
