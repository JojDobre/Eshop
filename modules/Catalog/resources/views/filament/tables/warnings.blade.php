@php
    /** @var list<array{key: string, text: string, tone: string, fix: string}> $warnings */
    $warnings = $getState() ?? [];
    $tone = collect($warnings)->contains('tone', 'danger') ? 'danger' : 'warning';
    $editUrl = \Modules\Catalog\Filament\Resources\Products\ProductResource::getUrl('edit', ['record' => $getRecord()]);
@endphp
<div class="admin-warn-cell" x-data="{ open: false }" x-on:mouseenter="open = true" x-on:mouseleave="open = false" x-on:click.stop>
    @if ($warnings === [])
        <span class="admin-warn-ok" aria-label="{{ __('catalog::admin.product.warnings.none') }}">
            {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::Check) }}
        </span>
    @else
        <button type="button" class="admin-warn-badge admin-tone-{{ $tone }}" x-on:click="open = ! open" x-bind:aria-expanded="open">
            {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedExclamationTriangle) }}
            <span>{{ count($warnings) }}</span>
        </button>
        <div class="admin-warn-pop" x-show="open" x-cloak x-transition.opacity>
            <p class="admin-warn-title">{{ trans_choice('catalog::admin.product.warnings.count', count($warnings), ['count' => count($warnings)]) }}</p>
            @foreach ($warnings as $warning)
                <div class="admin-warn-item admin-tone-{{ $warning['tone'] }}">
                    {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedExclamationTriangle) }}
                    <div>
                        <p>{{ $warning['text'] }}</p>
                        <a href="{{ $editUrl }}" class="admin-link">{{ $warning['fix'] }}</a>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
