{{-- Štvorček so začiatočným písmenom obchodu pred názvom v bočnom menu (ak obchod nemá vlastné logo). --}}
@if (blank(filament()->getBrandLogo()))
    <span class="admin-brand-mark" aria-hidden="true">{{ mb_substr((string) filament()->getBrandName(), 0, 1) }}</span>
@endif
