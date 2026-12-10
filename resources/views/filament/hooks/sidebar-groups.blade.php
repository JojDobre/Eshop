{{--
    Pri načítaní stránky je otvorená len skupina menu s aktívnou položkou, ostatné sú zbalené
    (rozbaliť sa dajú kliknutím). Zapíše sa pred tým, ako si Filament stav skupín načíta.
--}}
@php
    $collapsed = collect(filament()->getNavigation())
        ->filter(fn ($group) => filled($group->getLabel()) && ! $group->isActive())
        ->map(fn ($group) => (string) $group->getLabel())
        ->values();
@endphp
<script>
    try { localStorage.setItem('filament:sidebar:collapsed_groups', @js(json_encode($collapsed))); } catch (e) {}
</script>
