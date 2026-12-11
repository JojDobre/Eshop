{{-- Dlaždica súboru v knižnici: náhľad (alebo ikona dokumentu), štítok Nepoužitý, názov a veľkosť. --}}
@php
    /** @var \App\Models\MediaFile $file */
    $file = $getRecord();
    $extension = strtoupper(pathinfo($file->path, PATHINFO_EXTENSION));
@endphp
<div class="admin-media-tile">
    <div class="admin-media-preview">
        @if ($file->isImage())
            <img src="{{ $file->url() }}" alt="{{ $file->alt }}" loading="lazy">
        @else
            <span class="admin-media-doc">
                {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedDocument) }}
                <span>{{ $extension }}</span>
            </span>
        @endif
        @if (\App\Filament\Resources\MediaFiles\MediaFileResource::isUnused($file))
            <span class="admin-media-unused">{{ __('admin.media.unused') }}</span>
        @endif
    </div>
    <p class="admin-media-name" title="{{ $file->name }}">{{ $file->name }}</p>
    <p class="admin-media-size">{{ \Illuminate\Support\Number::fileSize((int) $file->size, 0) }}</p>
</div>
