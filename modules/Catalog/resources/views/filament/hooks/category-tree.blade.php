{{--
    Strom kategórií (F-Kategorie): zbalené rodiče sa pamätajú v prehliadači. Pravidlá skrytia sa skladajú do <style>,
    ktorý Livewire pri prekreslení tabuľky nemení (wire:ignore), takže zbalenie vydrží aj triedenie či vyhľadávanie.
--}}
<div wire:ignore class="admin-cat-tree" x-data="{
    key: 'admin.categories.collapsed',
    collapsed: [],
    init() {
        try { this.collapsed = JSON.parse(localStorage.getItem(this.key) || '[]') } catch (e) { this.collapsed = [] }
    },
    save() {
        try { localStorage.setItem(this.key, JSON.stringify(this.collapsed)) } catch (e) {}
    },
    toggle(id) {
        this.collapsed = this.collapsed.includes(id) ? this.collapsed.filter((item) => item !== id) : [...this.collapsed, id]
        this.save()
    },
    toggleAll() {
        this.collapsed = this.collapsed.length > 0
            ? []
            : [...new Set([...document.querySelectorAll('[data-cat-parent]')].map((element) => Number(element.dataset.catParent)))]
        this.save()
    },
    css() {
        if (this.collapsed.length === 0) return ''
        return this.collapsed.map((id) => '.admin-cat-in-' + id).join(',') + '{display:none!important}'
            + this.collapsed.map((id) => '.admin-cat-row-' + id + ' .admin-cat-chev svg').join(',') + '{transform:rotate(-90deg)}'
    },
}" x-on:admin-cat-toggle.window="toggle($event.detail.id)">
    <style x-text="css()"></style>
    <button type="button" class="admin-cat-toggle-all" x-on:click="toggleAll()">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" x-bind:style="collapsed.length > 0 ? '' : 'transform: rotate(180deg)'"><path d="m6 9 6 6 6-6"/></svg>
        <span x-text="collapsed.length > 0 ? @js(__('catalog::admin.category.expand_all')) : @js(__('catalog::admin.category.collapse_all'))">{{ __('catalog::admin.category.collapse_all') }}</span>
    </button>
</div>
