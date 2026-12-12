{{-- Dlaždica kategórie: obrázok, alebo sivá dlaždica s ikonou, ak obrázok chýba. --}}
@if (filled($record->image))
    <img class="admin-cat-tile" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($record->image) }}" alt="" loading="lazy">
@else
    <span class="admin-cat-tile is-empty" aria-hidden="true">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 17-5-5-9 8"/></svg>
    </span>
@endif
