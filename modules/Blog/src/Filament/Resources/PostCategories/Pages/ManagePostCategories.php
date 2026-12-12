<?php

namespace Modules\Blog\Filament\Resources\PostCategories\Pages;

use App\Filament\Concerns\HasSidePanel;
use Filament\Resources\Pages\ManageRecords;
use Modules\Blog\Filament\Resources\PostCategories\PostCategoryResource;
use Modules\Blog\Models\Post;
use Modules\Blog\Models\PostCategory;

class ManagePostCategories extends ManageRecords
{
    use HasSidePanel;

    protected static string $resource = PostCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->panelCreateAction()];
    }

    /** Podnadpis: počet kategórií a článkov. */
    public function getSubheading(): ?string
    {
        $categories = PostCategory::query()->count();
        $posts = Post::query()->count();

        return trans_choice('blog::admin.categories_summary', $categories, ['count' => $categories])
            .' · '.trans_choice('blog::admin.posts_count', $posts, ['count' => $posts]);
    }

    protected function panelName(): string
    {
        return 'post_category';
    }
}
