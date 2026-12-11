{{-- Veľký náhľad súboru v bočnom paneli. --}}
@if ($file)
    <div class="admin-media-preview is-large">
        @if ($file->isImage())
            <img src="{{ $file->url() }}" alt="{{ $file->alt }}">
        @else
            <span class="admin-media-doc">
                {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedDocument) }}
                <span>{{ strtoupper(pathinfo($file->path, PATHINFO_EXTENSION)) }}</span>
            </span>
        @endif
    </div>
@endif
