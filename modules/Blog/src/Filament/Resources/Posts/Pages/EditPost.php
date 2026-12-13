<?php

namespace Modules\Blog\Filament\Resources\Posts\Pages;

use App\Filament\Concerns\FillsContentTranslations;
use App\Filament\Concerns\HasHeaderSave;
use App\Filament\Pages\RecordHeading;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Modules\Blog\Filament\Resources\Posts\PostResource;
use Modules\Blog\Models\Post;
use Modules\Blog\Models\PostVersion;

class EditPost extends EditRecord
{
    use FillsContentTranslations, HasHeaderSave;

    protected static string $resource = PostResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (($data['status'] ?? null) === Post::PUBLISHED && empty($data['published_at'])) {
            $data['published_at'] = now();
        }

        return $data;
    }

    /** Hlavička: titulný obrázok, názov, stav, dátum, kategória, pripnutie a čakajúce komentáre. */
    public function getHeading(): string|Htmlable
    {
        /** @var Post $post */
        $post = $this->getRecord();
        $t = fn (string $key) => __('blog::admin.'.$key);
        $status = PostResource::displayStatus($post);
        $pending = $post->comments()->where('is_approved', false)->count();

        return RecordHeading::make($post->name, [
            ['text' => $t('statuses.'.$status), 'tone' => ['published' => 'success', 'scheduled' => 'warning', 'draft' => 'muted'][$status] ?? 'muted'],
            $post->published_at?->format($status === 'scheduled' ? 'j. n. Y H:i' : 'j. n. Y'),
            $post->category ? ['text' => $post->category->name, 'icon' => 'heroicon-o-folder'] : null,
            $post->is_pinned ? ['text' => $t('pinned'), 'icon' => 'heroicon-o-map-pin'] : null,
            $pending > 0 ? ['text' => trans_choice('blog::admin.pending_waiting', $pending, ['count' => $pending]), 'tone' => 'warning', 'icon' => 'heroicon-o-chat-bubble-left'] : null,
        ], $post->coverUrl(), 'heroicon-o-newspaper');
    }

    protected function getHeaderActions(): array
    {
        /** @var Post $post */
        $post = $this->getRecord();
        $t = fn (string $key) => __('blog::admin.'.$key);

        return [
            ...$this->localeSwitcherActions(),
            // Náhľad funguje aj pre koncept a naplánovaný článok (tajný odkaz, neindexuje sa).
            Action::make('preview')->label(fn () => $post->isPublished() ? $t('view_in_shop') : $t('preview'))
                ->icon(fn () => $post->isPublished() ? Heroicon::OutlinedArrowTopRightOnSquare : Heroicon::OutlinedEye)->color('gray')->link()
                ->extraAttributes(['class' => 'admin-view-link'])
                ->url(fn () => $post->isPublished() ? $post->url() : $post->previewUrl(), shouldOpenInNewTab: true),
            Action::make('versions')->label($t('versions'))->icon(Heroicon::OutlinedClock)->color('gray')->link()
                ->extraAttributes(['class' => 'admin-view-link'])
                ->modalDescription($t('versions_help'))
                ->schema([
                    Select::make('version')->label($t('version'))->required()
                        ->options(fn () => $post->versions()->with('user')->get()->mapWithKeys(fn (PostVersion $version) => [
                            $version->id => '#'.$version->version.' · '.$version->created_at?->format('j. n. Y H:i').($version->user ? ' · '.$version->user->name : ''),
                        ])->all()),
                ])
                ->action(function (array $data) use ($post, $t): void {
                    $version = $post->versions()->findOrFail($data['version']);
                    $post->restoreVersion($version);
                    Notification::make()->success()->title($t('restored'))->send();
                    $this->redirect(PostResource::getUrl('edit', ['record' => $post]));
                }),
            $this->headerSaveAction(),
        ];
    }
}
