{{-- Malý obrázok záznamu; bez obrázka ikona v jemnom štvorčeku. --}}
@php($thumb = $getState())
@if (filled($thumb['url'] ?? null))
    <img src="{{ $thumb['url'] }}" alt="" class="admin-thumb admin-thumb-img" loading="lazy">
@else
    <span class="admin-thumb">{{ \Filament\Support\generate_icon_html($thumb['icon']) }}</span>
@endif
