<?php

namespace Modules\Blog\Filament\Resources\Comments;

use App\Filament\AdminGroup;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Modules\Blog\Filament\Resources\Comments\Pages\ManageComments;
use Modules\Blog\Filament\Resources\Posts\PostResource;
use Modules\Blog\Models\PostComment;
use UnitEnum;

/**
 * Komentáre k článkom: schválenie, skrytie, zmazanie.
 */
class CommentResource extends Resource
{
    protected static ?string $model = PostComment::class;

    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?int $navigationSort = 32;

    protected static ?string $slug = 'blog/comments';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminGroup::Content;
    }

    public static function getModelLabel(): string
    {
        return __('blog::admin.comment');
    }

    public static function getPluralModelLabel(): string
    {
        return __('blog::admin.comments');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('blog.manage') ?? false;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = PostComment::query()->where('is_approved', false)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $key) => __('blog::admin.'.$key);

        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('post'))
            ->columns([
                ViewColumn::make('avatar')->label('')->view('filament.tables.initials')->width('1%'),
                // Komentár ako v návrhu: autor, e-mail a čas, pod tým text a odkaz na článok.
                ViewColumn::make('content')->label('')->view('blog::filament.comment-row')
                    ->searchable(['name', 'email', 'content']),
            ])
            // Riadok nevedie na článok – odkaz na článok je priamo v komentári.
            ->recordUrl(null)
            ->extraAttributes(['class' => 'admin-comments-table'])
            ->searchPlaceholder($t('search_comments'))
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('blog_post_id')->label($t('post_column'))->relationship('post', 'id')
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->name),
            ])
            ->recordActions([
                Action::make('approve')->label($t('approve'))->icon(Heroicon::OutlinedCheck)->color('success')
                    ->button()->size('sm')->extraAttributes(['class' => 'admin-approve-btn'])
                    ->visible(fn (PostComment $record) => ! $record->is_approved)
                    ->action(fn (PostComment $record) => $record->update(['is_approved' => true])),
                // Schválený komentár: štítok a tlačidlo na skrytie (návrh T-Komentare, záložka Všetky).
                Action::make('approvedBadge')->label($t('approved'))->icon(Heroicon::OutlinedCheck)->color('success')
                    ->badge()->disabled()->extraAttributes(['class' => 'admin-approved-badge'])
                    ->visible(fn (PostComment $record) => $record->is_approved),
                Action::make('hide')->label($t('hide'))->icon(Heroicon::OutlinedEyeSlash)->color('gray')
                    ->button()->outlined()->size('sm')
                    ->visible(fn (PostComment $record) => $record->is_approved)
                    ->action(fn (PostComment $record) => $record->update(['is_approved' => false])),
                // Telefón: kôš vedľa tlačidla Schváliť (F-M-Komentare).
                DeleteAction::make('deleteMobile')->label('')->icon(Heroicon::OutlinedTrash)->iconButton()
                    ->extraAttributes(['class' => 'admin-mobile-only admin-comment-delete']),
                ActionGroup::make([
                    Action::make('view')->label($t('open_post'))->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                        ->url(fn (PostComment $record) => $record->post ? PostResource::getUrl('edit', ['record' => $record->post]) : null),
                    DeleteAction::make(),
                ])->icon(Heroicon::EllipsisHorizontal)->color('gray'),
            ])
            ->toolbarActions([
                BulkAction::make('approve')->label($t('approve'))->icon(Heroicon::OutlinedCheck)->color('success')->outlined()
                    ->action(fn (Collection $records) => $records->each->update(['is_approved' => true]))->deselectRecordsAfterCompletion(),
                DeleteBulkAction::make()->outlined(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageComments::route('/')];
    }

    /** V menu pod položkou „PostResource“ (zobrazí sa po jej otvorení), aby bolo hlavné menu krátke. */
    public static function getNavigationParentItem(): ?string
    {
        return PostResource::getNavigationLabel();
    }
}
