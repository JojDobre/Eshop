{{-- Komentár v zozname: autor, e-mail a čas, text a odkaz na článok. --}}
@php
    /** @var \Modules\Blog\Models\PostComment $comment */
    $comment = $getRecord();
@endphp
<div class="admin-comment">
    <div class="admin-comment-head">
        <span class="admin-comment-avatar">{{ \Illuminate\Support\Str::upper(collect(preg_split('/\s+/', trim((string) $comment->name)))->filter()->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode('')) }}</span>
        <strong>{{ $comment->name }}</strong>
        @if (filled($comment->email))
            <span>{{ $comment->email }}</span>
        @endif
        <span class="admin-comment-date">· {{ \App\Filament\Tables\AdminColumns::relativeDay($comment->created_at) }} {{ $comment->created_at->format('H:i') }}</span>
    </div>
    <div class="admin-comment-text">{{ $comment->content }}</div>
    @if ($comment->post)
        <a class="admin-link admin-comment-post" href="{{ \Modules\Blog\Filament\Resources\Posts\PostResource::getUrl('edit', ['record' => $comment->post]) }}" x-on:click.stop>
            {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedDocumentText) }}
            {{ $comment->post->name }}
        </a>
    @endif
</div>
