{{-- Náhľad doplnku v košíku: zaškrtávacie pole, názov, príplatok a pole pre text zákazníka (F-M-Doplnky-uprava). --}}
<div class="admin-addon-preview">
    <div class="admin-addon-preview-head">
        <span class="admin-addon-preview-check" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7"/></svg>
        </span>
        <span class="admin-addon-preview-name">{{ filled($name) ? $name : __('catalog::admin.addon.name_placeholder') }}</span>
        <span class="admin-addon-preview-price">+{{ $price }}</span>
    </div>
    @if ($needsText)
        <div class="admin-addon-preview-input">{{ __('catalog::admin.addon.preview_text', ['label' => filled($label) ? $label : __('catalog::admin.addon.text_label_placeholder'), 'count' => $max]) }}</div>
    @endif
</div>
