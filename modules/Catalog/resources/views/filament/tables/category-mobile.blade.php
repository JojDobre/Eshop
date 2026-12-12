{{-- Riadok kategórie na telefóne (F-M-Kategorie): šípka, odsadenie podľa úrovne, počet produktov a podkategórií. --}}
@php
    /** @var \Modules\Catalog\Models\Category $record */
    $record = $getRecord();
    $resource = \Modules\Catalog\Filament\Resources\Categories\CategoryResource::class;
    $depth = $resource::depth($record);
    $children = (int) $record->children_count;
    $products = (int) $record->products_count;
    $warnings = $resource::warnings($record);
    $meta = collect([
        $record->is_visible ? null : __('catalog::admin.category.hidden'),
        $products === 0 ? __('admin.list.no_products') : trans_choice('admin.list.products_count', $products, ['count' => $products]),
        $children > 0 ? trans_choice('catalog::admin.category.children_count', $children, ['count' => $children]) : null,
    ])->filter();
@endphp
<span @class(['admin-mrow', 'admin-cat-mrow', 'is-child' => $depth > 0]) style="--admin-cat-depth: {{ $depth }}">
    @if ($children > 0)
        <button type="button" class="admin-cat-chev" data-cat-parent="{{ $record->getKey() }}"
            x-on:click.stop.prevent="$dispatch('admin-cat-toggle', { id: {{ $record->getKey() }} })"
            aria-label="{{ __('catalog::admin.category.toggle_children') }}">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
        </button>
    @else
        <span class="admin-cat-chev-space"></span>
    @endif
    @include('catalog::filament.tables.category-tile', ['record' => $record])
    <span class="admin-mrow-text">
        <span @class(['admin-mrow-title', 'is-child' => $depth > 0])>{{ $record->name }}</span>
        <span class="admin-mrow-meta">
            @if ($warnings !== [])
                @unless ($record->is_visible)
                    {{ __('catalog::admin.category.hidden') }} ·
                @endunless
                <span class="admin-mrow-warning">{{ $warnings[0]['text'] }}</span>
            @else
                {{ $meta->implode(' · ') }}
            @endif
        </span>
    </span>
    @if ($warnings !== [])
        <span class="admin-mrow-alert" aria-hidden="true">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 2 20h20z"/><path d="M12 10v4M12 17h.01"/></svg>
        </span>
    @endif
    <span class="admin-mrow-chevron" aria-hidden="true">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m9 6 6 6-6 6"/></svg>
    </span>
</span>
