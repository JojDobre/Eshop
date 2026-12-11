{{-- Komentár v zozname: autor, e-mail a čas, text a odkaz na článok. --}}
@php
    /** @var \Modules\Blog\Models\PostComment $comment */
    $comment = $getRecord();
@endphp
<div class="admin-comment">
    <div class="admin-comment-head">
        <strong>{{ $comment->name }}</strong>
        @if (filled($comment->email))
            <span>{{ $comment->email }}</span>
        @endif
        <span>· {{ \App\Filament\Tables\AdminColumns::relativeDay($comment->created_at) }} {{ $comment->created_at->format('H:i') }}</span>
        @unless ($comment->is_approved)
            <span class="admin-pill is-warning">{{ __('blog::admin.pending_badge') }}</span>
        @endunless
    </div>
    <div class="admin-comment-text">{{ $comment->content }}</div>
    @if ($comment->post)
        <a class="admin-link admin-comment-post" href="{{ \Modules\Blog\Filament\Resources\Posts\PostResource::getUrl('edit', ['record' => $comment->post]) }}" x-on:click.stop>
            {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedDocumentText) }}
            {{ $comment->post->name }}
        </a>
    @endif
</div>
