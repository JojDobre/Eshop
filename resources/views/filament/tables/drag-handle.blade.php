{{-- Úchyt na presunutie riadku: riadok sa označí ako položka Sortable a ťahá sa za túto ikonu. --}}
<span
    class="admin-drag-handle"
    x-sortable-handle
    x-init="$el.closest('tr')?.setAttribute('x-sortable-item', @js($getState()))"
    title="{{ __('admin.list.reorder_hint') }}"
    aria-hidden="true"
>
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
</span>
