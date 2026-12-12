{{-- Stĺpec upozornení: zelená fajka alebo počet upozornení s bublinou (text a odkaz na opravu). --}}
@php
    /** @var list<array{text: string, tone?: string, fix?: string, url?: string}> $warnings */
    $warnings = $getState() ?? [];
    $tone = collect($warnings)->contains('tone', 'danger') ? 'danger' : 'warning';
@endphp
<div class="admin-warn-cell" x-data="{ open: false }" x-on:mouseenter="open = true" x-on:mouseleave="open = false" x-on:click.stop>
    @if ($warnings === [])
        <span class="admin-warn-ok" title="{{ __('admin.list.no_warnings') }}">
            {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::Check) }}
        </span>
    @else
        <span class="admin-warn-anchor">
        <button type="button" class="admin-warn-badge admin-tone-{{ $tone }}" aria-label="{{ trans_choice('admin.list.warnings_count', count($warnings), ['count' => count($warnings)]) }}" x-on:click="open = ! open" x-bind:aria-expanded="open">
            {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedExclamationTriangle) }}
            @if (count($warnings) > 1)
                <span>{{ count($warnings) }}</span>
            @endif
        </button>
        <div class="admin-warn-pop" x-show="open" x-cloak x-transition.opacity>
            <p class="admin-warn-title">{{ trans_choice('admin.list.warnings_count', count($warnings), ['count' => count($warnings)]) }}</p>
            @foreach ($warnings as $warning)
                <div class="admin-warn-item admin-tone-{{ $warning['tone'] ?? 'warning' }}">
                    {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedExclamationTriangle) }}
                    <div>
                        <p>{{ $warning['text'] }}</p>
                        @if (filled($warning['fix'] ?? null) && filled($warning['url'] ?? null))
                            <a href="{{ $warning['url'] }}" class="admin-link">{{ $warning['fix'] }}</a>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
        </span>
    @endif
</div>
