<?php

namespace App\Filament\Resources\MediaFiles;

use App\Core\Content\MediaLibrary;
use App\Filament\AdminGroup;
use App\Filament\Resources\MediaFiles\Pages\ManageMediaFiles;
use App\Models\MediaFile;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use UnitEnum;

class MediaFileResource extends Resource
{
    protected static ?string $model = MediaFile::class;

    // Slovenčina a čeština nepíšu názvy veľkými začiatočnými písmenami každého slova.
    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static ?int $navigationSort = 90;

    protected static ?string $slug = 'media';

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminGroup::Content;
    }

    public static function getModelLabel(): string
    {
        return __('admin.media.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.media.title');
    }

    public static function canAccess(): bool
    {
        return (bool) (auth()->user()?->can('media.manage') || auth()->user()?->can('settings.manage'));
    }

    public static function form(Schema $schema): Schema
    {
        $t = fn (string $key) => __('admin.media.'.$key);

        return $schema->columns(1)->components([
            // Náhľad súboru nad formulárom a údaje o súbore pod ním (druh, rozmery, kde sa používa).
            View::make('filament.media-preview')->viewData(fn (?MediaFile $record) => ['file' => $record])
                ->visible(fn (?MediaFile $record) => $record !== null),
            TextInput::make('name')->label($t('name'))->required()->maxLength(255),
            TextInput::make('alt')->label($t('alt'))->helperText($t('alt_help'))->maxLength(255),
            View::make('filament.media-info')->viewData(fn (?MediaFile $record) => [
                'file' => $record,
                'usages' => $record ? app(MediaLibrary::class)->usages($record) : [],
            ])->visible(fn (?MediaFile $record) => $record !== null),
        ]);
    }

    /** Je súbor nepoužitý? (Výsledok sa pamätá počas požiadavky – dlaždica aj filter ho čítajú viackrát.) */
    public static function isUnused(MediaFile $record): bool
    {
        static $cache = [];

        return $cache[$record->getKey()] ??= ! app(MediaLibrary::class)->isUsed($record);
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $key) => __('admin.media.'.$key);

        return $table
            // Mriežka náhľadov ako v návrhu (na mobile dva stĺpce).
            ->columns([
                Stack::make([
                    ViewColumn::make('tile')->view('filament.tables.media-tile')
                        ->searchable(['name']),
                ]),
            ])
            ->contentGrid(['default' => 2, 'md' => 3, 'xl' => 4, '2xl' => 5])
            ->searchPlaceholder($t('search'))
            ->recordAction('edit')
            ->recordActions([
                EditAction::make()->hiddenLabel()->extraAttributes(['class' => 'hidden'])
                    ->modalHeading($t('file'))
                    ->extraModalFooterActions(fn (MediaFile $record) => [
                        Action::make('copyUrl')->label($t('copy_url'))->icon(Heroicon::OutlinedLink)->color('gray')
                            ->alpineClickHandler('window.navigator.clipboard.writeText('.json_encode($record->url()).'); $tooltip('.json_encode($t('copied')).', { timeout: 1500 })'),
                        Action::make('open')->label($t('open'))->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')->iconButton()
                            ->url($record->url(), shouldOpenInNewTab: true),
                        self::deleteAction(),
                    ]),
                // Skryté – mazanie z riadku (napr. klávesnicou alebo v testoch); viditeľné je v paneli súboru
                self::deleteAction()->hiddenLabel()->extraAttributes(['class' => 'hidden']),
            ])
            ->toolbarActions([
                BulkAction::make('deleteUnused')->label($t('delete_unused'))->icon(Heroicon::OutlinedTrash)->color('danger')->outlined()
                    ->requiresConfirmation()
                    ->action(function (Collection $records) use ($t): void {
                        self::notifyDeleted(app(MediaLibrary::class)->deleteUnused($records));
                    })
                    ->deselectRecordsAfterCompletion(),
            ])
            ->defaultSort('created_at', 'desc');
    }

    /**
     * Oznámenie po hromadnom zmazaní nepoužívaných súborov.
     *
     * @param  array{deleted: int, skipped: int}  $result
     */
    public static function notifyDeleted(array $result): void
    {
        Notification::make()->success()
            ->title(__('admin.media.deleted', ['count' => $result['deleted']]))
            ->body($result['skipped'] > 0 ? __('admin.media.skipped_in_use', ['count' => $result['skipped']]) : null)
            ->send();
    }

    /** Zmazanie súboru: používaný súbor (produkt, stránka, šablóna…) sa nedá zmazať – obchod by prišiel o obrázok. */
    public static function deleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->before(function (MediaFile $record, DeleteAction $action): void {
                if (app(MediaLibrary::class)->isUsed($record)) {
                    Notification::make()->danger()->title(__('admin.media.in_use'))->body(__('admin.media.in_use_help'))->send();
                    $action->cancel();
                }
            });
    }

    public static function getPages(): array
    {
        return ['index' => ManageMediaFiles::route('/')];
    }
}
