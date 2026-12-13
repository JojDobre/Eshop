{{-- Mobil (F-M-Clanky): rozcestník na komentáre a kategórie, nad zoznamom „Najnovšie“. --}}
@php
    $pending = \Modules\Blog\Models\PostComment::query()->where('is_approved', false)->count();
    $categories = \Modules\Blog\Models\PostCategory::query()->count();
    $posts = \Modules\Blog\Models\Post::query()->count();
@endphp
<div class="admin-blog-hub admin-mobile-only">
    <div class="admin-blog-hub-cards">
        <a href="{{ \Modules\Blog\Filament\Resources\Comments\CommentResource::getUrl() }}" class="admin-blog-hub-card">
            <span class="admin-blog-hub-icon is-warning">{{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedChatBubbleLeft) }}</span>
            <span><strong>{{ __('blog::admin.comments') }}</strong><small>{{ trans_choice('blog::admin.mobile.pending', $pending, ['count' => $pending]) }}</small></span>
        </a>
        <a href="{{ \Modules\Blog\Filament\Resources\PostCategories\PostCategoryResource::getUrl() }}" class="admin-blog-hub-card">
            <span class="admin-blog-hub-icon">{{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedFolder) }}</span>
            <span><strong>{{ __('blog::admin.mobile.categories') }}</strong><small>{{ trans_choice('blog::admin.mobile.categories_count', $categories, ['count' => $categories]) }}</small></span>
        </a>
    </div>
    <div class="admin-blog-hub-label"><span>{{ __('blog::admin.mobile.newest') }}</span><span>{{ trans_choice('blog::admin.summary', $posts, ['count' => $posts]) }}</span></div>
</div>
