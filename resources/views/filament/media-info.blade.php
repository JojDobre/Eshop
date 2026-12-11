{{-- Údaje o súbore (druh, rozmery, veľkosť, nahraný, adresa) a kde sa používa. --}}
@if ($file)
    @php($t = fn (string $key, array $replace = []) => __('admin.media.'.$key, $replace))
    <dl class="admin-media-info">
        <dt>{{ $t('kind') }}</dt>
        <dd>{{ $file->isImage() ? $t('kind_image', ['type' => strtoupper(pathinfo($file->path, PATHINFO_EXTENSION))]) : $t('kind_document', ['type' => strtoupper(pathinfo($file->path, PATHINFO_EXTENSION))]) }}</dd>
        @if ($file->width)
            <dt>{{ $t('dimensions') }}</dt>
            <dd>{{ $file->width }} × {{ $file->height }} px</dd>
        @endif
        <dt>{{ $t('size') }}</dt>
        <dd>{{ \Illuminate\Support\Number::fileSize((int) $file->size, 0) }}</dd>
        <dt>{{ $t('uploaded_at') }}</dt>
        <dd>{{ $file->created_at?->format('j. n. Y') }}{{ $file->uploader?->name ? ' · '.$file->uploader->name : '' }}</dd>
        <dt>{{ $t('address') }}</dt>
        <dd class="admin-media-url">{{ parse_url($file->url(), PHP_URL_PATH) }}</dd>
    </dl>
    <p class="admin-detail-title">{{ $t('where_used') }}</p>
    @if ($usages === [])
        <p class="admin-muted-text">{{ $t('not_used') }}</p>
    @else
        <ul class="admin-usage-list">
            @foreach ($usages as $table => $count)
                <li>{{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedLink) }} {{ __('admin.media.usage_tables.'.$table) }} · {{ $count }}×</li>
            @endforeach
        </ul>
    @endif
@endif
