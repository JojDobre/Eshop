<?php

namespace Modules\Blog\Filament\Resources\Posts\Pages;

use App\Filament\Settings\SettingsLinkAction;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Modules\Blog\Filament\Pages\ManageBlogSettings;
use Modules\Blog\Filament\Resources\Comments\CommentResource;
use Modules\Blog\Filament\Resources\PostCategories\PostCategoryResource;
use Modules\Blog\Filament\Resources\Posts\PostResource;
use Modules\Blog\Models\Post;
use Modules\Blog\Models\PostComment;

class ListPosts extends ListRecords
{
    protected static string $resource = PostResource::class;

    protected function getHeaderActions(): array
    {
        $pending = $this->pendingComments();

        return [
            Action::make('categories')->label(__('blog::admin.categories'))->icon(Heroicon::OutlinedFolder)->color('gray')
                ->url(PostCategoryResource::getUrl()),
            Action::make('comments')->label(__('blog::admin.comments'))->icon(Heroicon::OutlinedChatBubbleLeft)->color('gray')
                ->badge($pending ?: null)->badgeColor('primary')
                ->url(CommentResource::getUrl()),
            SettingsLinkAction::make(ManageBlogSettings::class),
            CreateAction::make()->label(__('blog::admin.add')),
        ];
    }

    /** Podnadpis: počet článkov a komentáre čakajúce na schválenie. */
    public function getSubheading(): ?string
    {
        $count = Post::query()->count();
        $pending = $this->pendingComments();

        return collect([
            trans_choice('blog::admin.summary', $count, ['count' => $count]),
            $pending > 0 ? trans_choice('blog::admin.summary_pending', $pending, ['count' => $pending]) : null,
        ])->filter()->implode(' · ');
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
}
