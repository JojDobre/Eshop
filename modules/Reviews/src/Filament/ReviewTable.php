<?php

namespace Modules\Reviews\Filament;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\HtmlString;
use Modules\Reviews\Models\Review;

/**
 * Spoločný formulár a tabuľka hodnotení (zoznam hodnotení aj záložka pri produkte).
 */
final class ReviewTable
{
    /**
     * @return list<Field>
     */
    public static function form(): array
    {
        $t = fn (string $key) => __('reviews::admin.'.$key);

        return [
            TextInput::make('author_name')->label($t('author'))->required()->maxLength(80),
            Select::make('rating')->label($t('rating'))->required()->options([5 => '★★★★★', 4 => '★★★★', 3 => '★★★', 2 => '★★', 1 => '★']),
            TextInput::make('title')->label($t('title'))->maxLength(120)->columnSpanFull(),
            Textarea::make('body')->label($t('body'))->rows(4)->maxLength(3000)->columnSpanFull(),
            Textarea::make('pros')->label($t('pros'))->rows(2)->maxLength(1000),
            Textarea::make('cons')->label($t('cons'))->rows(2)->maxLength(1000),
            Select::make('status')->label($t('status'))->required()->selectablePlaceholder(false)
                ->options(collect([Review::PENDING, Review::APPROVED, Review::REJECTED])->mapWithKeys(fn ($status) => [$status => $t('statuses.'.$status)])->all()),
            Textarea::make('reply')->label($t('reply'))->helperText($t('reply_help'))->rows(3)->maxLength(3000)->columnSpanFull(),
        ];
    }

    public static function table(Table $table, bool $withProduct = true): Table
    {
        $t = fn (string $key) => __('reviews::admin.'.$key);

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('product'))
            ->columns(array_values(array_filter([
                // Hodnotenie: hviezdičky a nadpis, pod nimi začiatok textu.
                TextColumn::make('title')->label($t('review'))->searchable(['title', 'body', 'author_name'])
                    ->formatStateUsing(fn (?string $state, Review $record) => new HtmlString(
                        '<span class="admin-stars" aria-label="'.e($record->rating.' / 5').'">'.str_repeat('★', $record->rating).'<i>'.str_repeat('★', 5 - $record->rating).'</i></span> '
                        .'<strong>'.e($state ?: '—').'</strong>'))
                    ->description(fn (Review $record) => str($record->body)->limit(90))
                    ->placeholder(fn (Review $record) => new HtmlString('<span class="admin-stars">'.str_repeat('★', $record->rating).'<i>'.str_repeat('★', 5 - $record->rating).'</i></span>'))
                    ->wrap(),
                TextColumn::make('rating')->label($t('rating'))->sortable()->toggleable(isToggledHiddenByDefault: true),
                $withProduct ? TextColumn::make('product.name')->label($t('product'))->searchable()->limit(32) : null,
                TextColumn::make('author_name')->label($t('author'))->searchable()->weight('medium')
                    ->icon(fn (Review $record) => $record->isVerified() ? Heroicon::CheckBadge : null)
                    ->iconColor('success')->iconPosition('after')
                    ->tooltip(fn (Review $record) => $record->isVerified() ? $t('verified') : null)
                    ->description(fn (Review $record) => $record->created_at?->diffForHumans()),
                TextColumn::make('status')->label($t('status'))->badge()
                    ->formatStateUsing(fn (string $state) => $t('statuses.'.$state))
                    ->color(fn (string $state) => match ($state) {
                        Review::APPROVED => 'success', Review::REJECTED => 'gray', default => 'warning'
                    }),
                TextColumn::make('created_at')->label($t('created_at'))->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])))
            ->searchPlaceholder($t('search'))
            ->filters([
                SelectFilter::make('status')->label($t('status'))
                    ->options(collect([Review::PENDING, Review::APPROVED, Review::REJECTED])->mapWithKeys(fn ($status) => [$status => $t('statuses.'.$status)])->all()),
                TernaryFilter::make('verified')->label($t('verified'))
                    ->queries(true: fn (Builder $query) => $query->whereNotNull('order_id'), false: fn (Builder $query) => $query->whereNull('order_id')),
                SelectFilter::make('rating')->label($t('rating'))->options([5 => '5', 4 => '4', 3 => '3', 2 => '2', 1 => '1']),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                ActionGroup::make([
                    Action::make('approve')->label($t('approve'))->icon(Heroicon::OutlinedCheck)->color('success')
                        ->visible(fn (Review $record) => $record->status !== Review::APPROVED)
                        ->action(fn (Review $record) => $record->update(['status' => Review::APPROVED])),
                    Action::make('reject')->label($t('reject'))->icon(Heroicon::OutlinedXMark)->color('danger')
                        ->visible(fn (Review $record) => $record->status === Review::PENDING)
                        ->action(fn (Review $record) => $record->update(['status' => Review::REJECTED])),
                    EditAction::make()->schema(self::form())
                        ->mutateDataUsing(fn (array $data, Review $record) => [...$data, 'replied_at' => filled($data['reply'] ?? null) && $data['reply'] !== $record->reply ? now() : $record->replied_at])
                        // V paneli: uložiť a zároveň schváliť alebo zamietnuť.
                        ->extraModalFooterActions(fn (EditAction $action, Review $record) => $record->status === Review::PENDING ? [
                            $action->makeModalSubmitAction('saveApprove', ['status' => Review::APPROVED])->label($t('save_approve'))->color('success')->icon(Heroicon::OutlinedCheck),
                            $action->makeModalSubmitAction('saveReject', ['status' => Review::REJECTED])->label($t('reject'))->color('danger')->outlined()->icon(Heroicon::OutlinedXMark),
                        ] : [])
                        ->after(function (Review $record, array $arguments): void {
                            if (in_array($arguments['status'] ?? null, [Review::APPROVED, Review::REJECTED], true)) {
                                $record->update(['status' => $arguments['status']]);
                            }
                        }),
                    DeleteAction::make(),
                ])->icon(Heroicon::EllipsisHorizontal)->color('gray'),
            ])
            ->toolbarActions([
                BulkAction::make('approve_selected')->label($t('approve'))->icon(Heroicon::OutlinedCheck)
                    ->action(fn (Collection $records) => $records->each->update(['status' => Review::APPROVED])),
                BulkAction::make('reject_selected')->label($t('reject'))->icon(Heroicon::OutlinedXMark)->color('danger')
                    ->action(fn (Collection $records) => $records->each->update(['status' => Review::REJECTED])),
            ]);
    }
}
