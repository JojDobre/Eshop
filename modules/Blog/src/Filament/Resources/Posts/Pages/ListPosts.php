<?php

namespace Modules\Blog\Filament\Resources\Posts\Pages;

use App\Filament\Settings\SettingsLinkAction;
use App\Filament\Tables\HasListSort;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Modules\Blog\Filament\Pages\ManageBlogSettings;
use Modules\Blog\Filament\Resources\Comments\CommentResource;
use Modules\Blog\Filament\Resources\PostCategories\PostCategoryResource;
use Modules\Blog\Filament\Resources\Posts\PostResource;
use Modules\Blog\Models\Post;
use Modules\Blog\Models\PostCategory;
use Modules\Blog\Models\PostComment;

class ListPosts extends ListRecords
{
    use HasListSort;

    protected static string $resource = PostResource::class;

    /** Triedenie tlačidlom v lište tabuľky (F-Clanky: „Najnovšie“). */
    public static function listSorts(): array
    {
        return [
            'newest' => ['label' => __('admin.list.sort.newest'), 'column' => 'published_at', 'direction' => 'desc'],
            'oldest' => ['label' => __('admin.list.sort.oldest'), 'column' => 'published_at', 'direction' => 'asc'],
            'name' => ['label' => __('blog::admin.sort_name'), 'column' => 'name', 'direction' => 'asc'],
        ];
    }

    /** Na mobile rozcestník Komentáre a Kategórie nad zoznamom. */
    public function tableToolbarAfter(): View
    {
        return view('blog::filament.posts-hub');
    }

    /** Na mobile nadpis „Blog“ (F-M-Clanky). */
    public function getHeading(): string|Htmlable
    {
        return new HtmlString('<span class="admin-mobile-hidden">'.e(__('blog::admin.posts')).'</span>'
            .'<span class="admin-mobile-only">'.e(__('blog::admin.mobile.heading')).'</span>');
    }

    protected function getHeaderActions(): array
    {
        $pending = $this->pendingComments();

        return [
            Action::make('categories')->label(__('blog::admin.categories'))->icon(Heroicon::OutlinedFolder)->color('gray')
                ->url(PostCategoryResource::getUrl())->extraAttributes(['class' => 'admin-mobile-hidden admin-tablet-hidden']),
            Action::make('comments')->label(__('blog::admin.comments'))->icon(Heroicon::OutlinedChatBubbleLeft)->color('gray')
                ->badge($pending ?: null)->badgeColor('primary')
                ->url(CommentResource::getUrl())->extraAttributes(['class' => 'admin-mobile-hidden admin-posts-comments']),
            SettingsLinkAction::make(ManageBlogSettings::class)->extraAttributes(['class' => 'admin-mobile-hidden admin-tablet-hidden'], merge: true),
            CreateAction::make()->label(__('blog::admin.add')),
        ];
    }

    /** Podnadpis: počet článkov a komentáre čakajúce na schválenie. */
    public function getSubheading(): string|Htmlable|null
    {
        $count = Post::query()->count();
        $pending = $this->pendingComments();
        $countText = trans_choice('blog::admin.summary', $count, ['count' => $count]);

        $wide = collect([
            $countText,
            $pending > 0 ? trans_choice('blog::admin.summary_pending', $pending, ['count' => $pending]) : null,
        ])->filter()->implode(' · ');

        // Na mobile počet článkov, naplánovaných a konceptov.
        $scheduled = Post::query()->where('status', Post::PUBLISHED)->where('published_at', '>', now())->count();
        $drafts = Post::query()->where('status', Post::DRAFT)->count();
        $mobile = collect([
            $countText,
            $scheduled > 0 ? trans_choice('blog::admin.mobile.scheduled_count', $scheduled, ['count' => $scheduled]) : null,
            $drafts > 0 ? trans_choice('blog::admin.mobile.drafts_count', $drafts, ['count' => $drafts]) : null,
        ])->filter()->implode(' · ');

        return new HtmlString('<span class="admin-mobile-hidden">'.e($wide).'</span><span class="admin-mobile-only">'.e($mobile).'</span>');
    }

    public function getTabs(): array
    {
        $t = fn (string $key) => __('blog::admin.tabs.'.$key);
        $published = fn (Builder $query) => $query->where('status', Post::PUBLISHED)->where(fn (Builder $q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
        $scheduled = fn (Builder $query) => $query->where('status', Post::PUBLISHED)->where('published_at', '>', now());
        $drafts = fn (Builder $query) => $query->where('status', Post::DRAFT);

        return [
            'all' => Tab::make($t('all'))->badge(Post::query()->count()),
            'published' => Tab::make($t('published'))->badge($published(Post::query())->count())->modifyQueryUsing($published),
            'scheduled' => Tab::make($t('scheduled'))->badge($scheduled(Post::query())->count())->modifyQueryUsing($scheduled),
            'drafts' => Tab::make($t('drafts'))->badge($drafts(Post::query())->count())->modifyQueryUsing($drafts),
        ];
    }

    private function pendingComments(): int
    {
        return PostComment::query()->where('is_approved', false)->count();
    }

    /** Rýchly filter kategórie v lište (F-Clanky). */
    public function toolbarFilter(): array
    {
        return [
            'name' => 'blog_category_id',
            'label' => __('blog::admin.category_short'),
            'options' => PostCategory::query()->get()->mapWithKeys(fn ($category) => [$category->id => $category->name])->sort()->all(),
        ];
    }
}
