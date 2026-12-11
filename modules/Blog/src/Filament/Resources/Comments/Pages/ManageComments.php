<?php

namespace Modules\Blog\Filament\Resources\Comments\Pages;

use App\Filament\Settings\SettingsLinkAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Modules\Blog\Filament\Pages\ManageBlogSettings;
use Modules\Blog\Filament\Resources\Comments\CommentResource;
use Modules\Blog\Models\PostComment;

class ManageComments extends ManageRecords
{
    protected static string $resource = CommentResource::class;

    protected function getHeaderActions(): array
    {
        return [SettingsLinkAction::make(ManageBlogSettings::class)];
    }

    /** Podnadpis: koľko komentárov čaká na schválenie. */
    public function getSubheading(): ?string
    {
        $pending = PostComment::query()->where('is_approved', false)->count();

        return $pending > 0
            ? trans_choice('blog::admin.summary_pending', $pending, ['count' => $pending]).' · '.__('blog::admin.comments_hint')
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
}
