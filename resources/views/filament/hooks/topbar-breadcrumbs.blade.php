{{-- Drobčeková navigácia vľavo v hornej lište (skupina / zoznam / záznam). --}}
@php($crumbs = \App\Filament\Shell\AdminShell::breadcrumbs())
<nav class="admin-crumbs" aria-label="{{ __('filament::components/breadcrumbs.label') }}">
    @foreach ($crumbs as $crumb)
        @if (! $loop->first)
            <span class="admin-crumbs-sep" aria-hidden="true">/</span>
        @endif
        @if ($crumb['url'] && ! $loop->last)
            <a href="{{ $crumb['url'] }}">{{ $crumb['label'] }}</a>
        @else
            <span @class(['admin-crumbs-current' => $loop->last]) @if ($loop->last) aria-current="page" @endif>{{ $crumb['label'] }}</span>
        @endif
    @endforeach
</nav>
