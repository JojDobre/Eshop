{{-- Mobil (F-M-WebFormular): záložky Polia / Nastavenia / Náhľad namiesto sekcií pod sebou. --}}
<div
    class="admin-segmented admin-form-tabs admin-mobile-only"
    role="tablist"
    x-data="{ tab: 'fields' }"
    x-init="document.body.dataset.formTab = tab; $watch('tab', value => document.body.dataset.formTab = value)"
    x-on:livewire:navigating.window="delete document.body.dataset.formTab"
>
    @foreach (['fields' => __('forms::admin.tab_fields'), 'settings' => __('forms::admin.settings'), 'preview' => __('forms::admin.preview')] as $key => $label)
        <button type="button" role="tab" x-on:click="tab = '{{ $key }}'" x-bind:aria-pressed="tab === '{{ $key }}'">{{ $label }}</button>
    @endforeach
</div>
