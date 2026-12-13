<?php

namespace Modules\Blog\Filament\Resources\Comments\Pages;

use App\Filament\Settings\SettingsLinkAction;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Modules\Blog\Filament\Pages\ManageBlogSettings;
use Modules\Blog\Filament\Resources\Comments\CommentResource;
use Modules\Blog\Models\Post;
use Modules\Blog\Models\PostComment;

class ManageComments extends ManageRecords
{
    protected static string $resource = CommentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            SettingsLinkAction::make(ManageBlogSettings::class, __('blog::admin.settings_title')),
            // Telefón (F-M-Komentare): schváliť všetky čakajúce naraz (na PC a tablete cez výber riadkov).
            Action::make('approveAll')->label(__('blog::admin.approve_all'))
                ->icon(Heroicon::OutlinedCheck)->color('success')
                ->extraAttributes(['class' => 'admin-mobile-only'])
                ->visible(fn (): bool => PostComment::query()->where('is_approved', false)->exists())
                ->requiresConfirmation()
                ->action(function (): void {
                    $count = PostComment::query()->where('is_approved', false)->update(['is_approved' => true]);
                    Notification::make()->success()
                        ->title(trans_choice('blog::admin.approved_count', $count, ['count' => $count]))->send();
                }),
        ];
    }

    /** Podnadpis: koľko komentárov čaká na schválenie. */
    public function getSubheading(): string|Htmlable|null
    {
        $pending = PostComment::query()->where('is_approved', false)->count();

        // Na tablete a telefóne iba počet, vysvetlenie len na počítači (F-T-Komentare).
        return $pending > 0
            ? new HtmlString(e(trans_choice('blog::admin.summary_pending', $pending, ['count' => $pending]))
                .'<span class="admin-mobile-hidden admin-tablet-hidden"> · '.e(__('blog::admin.comments_hint')).'</span>')
            : __('blog::admin.comments_none_pending');
    }

    public function getTabs(): array
    {
        $t = fn (string $key) => __('blog::admin.comment_tabs.'.$key);

        return [
            'pending' => Tab::make($t('pending'))->badge(PostComment::query()->where('is_approved', false)->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_approved', false)),
            'approved' => Tab::make($t('approved'))->badge(PostComment::query()->where('is_approved', true)->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_approved', true)),
            'all' => Tab::make($t('all'))->badge(PostComment::query()->count()),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return PostComment::query()->where('is_approved', false)->exists() ? 'pending' : 'all';
    }

    /** Rýchly filter článku v lište (F-Komentare). */
    public function toolbarFilter(): array
    {
        return [
            'name' => 'blog_post_id',
            'label' => __('blog::admin.post_column'),
            'options' => Post::query()->whereHas('comments')->get()->mapWithKeys(fn ($post) => [$post->id => $post->name])->sort()->all(),
        ];
    }
}
