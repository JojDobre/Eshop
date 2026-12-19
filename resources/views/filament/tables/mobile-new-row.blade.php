{{-- Posledný riadok zoznamu na telefóne (návrh F-M-*): „+ Nový …“ otvorí pridanie v bočnom paneli. --}}
<button type="button" class="admin-mrow-new {{ ($empty ?? false) ? 'is-empty' : '' }}" wire:click="newInPanel">
    <span class="admin-mrow-new-spacer"></span>
    <span class="admin-mrow-new-tile" aria-hidden="true">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
    </span>
    {{ $label }}
</button>
