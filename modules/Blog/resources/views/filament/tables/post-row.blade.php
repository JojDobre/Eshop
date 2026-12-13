{{-- Riadok článku na telefóne (F-M-Clanky): obrázok, názov, dátum a autor alebo upozornenie, kategória a komentáre. --}}
@php
    /** @var \Modules\Blog\Models\Post $post */
    $post = $getRecord();
    $resource = \Modules\Blog\Filament\Resources\Posts\PostResource::class;
    $warning = $resource::warnings($post)[0]['text'] ?? null;
    $scheduled = $resource::displayStatus($post) === 'scheduled';
    $meta = match (true) {
        $scheduled => __('blog::admin.mobile.scheduled', ['date' => $post->published_at?->format('j. n. Y H:i')]),
        $post->published_at !== null => collect([$post->published_at->format('j. n. Y'), $post->author?->name])->filter()->implode(' · '),
        default => __('blog::admin.statuses.draft'),
    };
    $pending = (int) $post->pending_comments_count;
    $cover = $post->coverUrl();
@endphp
<span class="admin-mrow admin-post-row">
    <span @class(['admin-post-thumb', 'is-empty' => ! $cover])>
        @if ($cover)
            <img src="{{ $cover }}" alt="" loading="lazy">
        @else
            {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedPhoto) }}
        @endif
    </span>
    <span class="admin-mrow-text">
        <span class="admin-mrow-title">{{ $post->name }}</span>
        <span class="admin-mrow-meta">
            @if ($warning)
                <span class="admin-mrow-warning">{{ $warning }}</span>
            @else
                <span @class(['admin-tone-info' => $scheduled])>{{ $meta }}</span>
            @endif
        </span>
        <span class="admin-post-chips">
            @if ($post->category)
                <span class="admin-post-chip">{{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedFolder) }}{{ $post->category->name }}</span>
            @endif
            @if ($pending > 0)
                <span class="admin-post-chip is-warning">{{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedChatBubbleLeft) }}{{ trans_choice('blog::admin.pending_count', $pending, ['count' => $pending]) }}</span>
            @elseif ((int) $post->comments_count > 0)
                <span class="admin-post-chip">{{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedChatBubbleLeft) }}{{ (int) $post->comments_count }}</span>
            @endif
        </span>
    </span>
    @if ($warning)
        <span class="admin-mrow-alert" aria-hidden="true">{{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedExclamationTriangle) }}</span>
    @endif
    <span class="admin-mrow-chevron" aria-hidden="true">{{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::ChevronRight) }}</span>
</span>
