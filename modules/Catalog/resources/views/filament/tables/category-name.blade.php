{{-- Názov kategórie v strome (F-Kategorie): šípka rozbalenia, dlaždica s obrázkom, názov a podkategórie alebo adresa. --}}
@php
    /** @var \Modules\Catalog\Models\Category $record */
    $record = $getRecord();
    $depth = \Modules\Catalog\Filament\Resources\Categories\CategoryResource::depth($record);
    $children = (int) $record->children_count;
@endphp
{{-- Podkategórie odsadené o šírku šípky a medzeru (32 px), každá ďalšia úroveň o 22 px. --}}
<div class="admin-cat-name" style="padding-left: {{ $depth === 0 ? 0 : (2 + ($depth - 1) * 1.375) }}rem">
    @if ($children > 0)
        <button type="button" class="admin-cat-chev" data-cat-parent="{{ $record->getKey() }}"
            x-on:click.stop.prevent="$dispatch('admin-cat-toggle', { id: {{ $record->getKey() }} })"
            aria-label="{{ __('catalog::admin.category.toggle_children') }}">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
        </button>
    @elseif ($depth === 0)
        <span class="admin-cat-chev-space"></span>
    @endif
    @include('catalog::filament.tables.category-tile', ['record' => $record])
    <span class="admin-cat-text">
        <span @class(['admin-cat-title', 'is-child' => $depth > 0])>
            {{ $record->name }}
            @unless ($record->is_visible)
                <span class="admin-cat-hidden-chip">{{ __('catalog::admin.category.hidden') }}</span>
            @endunless
        </span>
        <span class="admin-cat-meta">
            {{ $children > 0
                ? trans_choice('catalog::admin.category.children_count', $children, ['count' => $children])
                : \Modules\Catalog\Filament\Resources\Categories\CategoryResource::pathLabel($record) }}
        </span>
    </span>
    @if ($depth === 0)
        {{-- Bunka je odkaz na úpravu, preto tlačidlo (vnorený odkaz by prehliadač rozdelil). --}}
        <button type="button" class="admin-cat-quick"
            x-on:click.stop.prevent="Livewire.navigate(@js(\Modules\Catalog\Filament\Resources\Categories\CategoryResource::getUrl('create', ['parent' => $record->getKey()])))">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            {{ __('catalog::admin.category.quick_child') }}
        </button>
    @endif
</div>
