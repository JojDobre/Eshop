<?php

namespace App\Filament\Resources\MediaFiles\Pages;

use App\Core\Content\MediaLibrary;
use App\Filament\Concerns\HasSidePanel;
use App\Filament\Resources\MediaFiles\MediaFileResource;
use App\Filament\Tables\HasListSort;
use App\Models\MediaFile;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Number;

class ManageMediaFiles extends ManageRecords
{
    use HasListSort;

    /** Triedenie knižnice (F-Subory). */
    public static function listSorts(): array
    {
        return [
            'newest' => ['label' => __('admin.list.sort.newest'), 'column' => 'created_at', 'direction' => 'desc'],
            'oldest' => ['label' => __('admin.list.sort.oldest'), 'column' => 'created_at', 'direction' => 'asc'],
            'name' => ['label' => __('admin.list.sort.name'), 'column' => 'name', 'direction' => 'asc'],
            'largest' => ['label' => __('admin.list.sort.largest'), 'column' => 'size', 'direction' => 'desc'],
        ];
    }

    use HasSidePanel;

    protected static string $resource = MediaFileResource::class;

    protected function panelName(): string
    {
        return 'media_file';
    }

    /** Súbory sa nahrávajú tlačidlom v hlavičke, panel slúži na detail vybraného súboru. */
    public function panelCanCreate(): bool
    {
        return false;
    }

    public function panelFooterView(): ?string
    {
        return 'filament.media-panel-foot';
    }

    public function mount(): void
    {
        parent::mount();

        // Doplní obrázky nahraté pri produktoch, kategóriách, blogu, blokoch a v šablóne.
        app(MediaLibrary::class)->syncOccasionally();
    }

    /** Podnadpis: počet súborov, celková veľkosť a koľko sa nikde nepoužíva. */
    /** Na telefóne kratší nadpis „Súbory“ (F-M-Subory). */
    public function getHeading(): string|Htmlable
    {
        return new HtmlString('<span class="admin-mobile-hidden">'.e(parent::getHeading()).'</span><span class="admin-mobile-only">'.e(__('admin.media.heading_short')).'</span>');
    }

    public function getSubheading(): string|Htmlable|null
    {
        $files = MediaFile::query()->get(['id', 'path', 'size']);
        $unused = $files->count() <= 500 ? $files->filter(fn (MediaFile $file) => MediaFileResource::isUnused($file))->count() : 0;

        // Počet nepoužitých iba na tablete a počítači.
        return new HtmlString(e(trans_choice('admin.media.summary', $files->count(), ['count' => $files->count()]).' · '.Number::fileSize((int) $files->sum('size'), 0))
            .($unused > 0 ? '<span class="admin-mobile-hidden"> · '.e(trans_choice('admin.media.summary_unused', $unused, ['count' => $unused])).'</span>' : ''));
    }

    public function getTabs(): array
    {
        $t = fn (string $key) => __('admin.media.'.$key);
        $images = fn (Builder $query) => $query->where('mime_type', 'like', 'image/%');
        $documents = fn (Builder $query) => $query->where(fn (Builder $q) => $q->where('mime_type', 'not like', 'image/%')->orWhereNull('mime_type'));

        return [
            'all' => Tab::make(__('admin.tabs.all'))->badge(MediaFile::query()->count()),
            'images' => Tab::make($t('images'))->badge($images(MediaFile::query())->count())->modifyQueryUsing($images),
            'documents' => Tab::make($t('documents'))->badge($documents(MediaFile::query())->count())->modifyQueryUsing($documents),
        ];
    }

    /** „Zmazať nepoužívané“ v lište vedľa triedenia (F-Subory): zmaže všetky súbory, ktoré sa nikde nepoužívajú. */
    public function deleteAllUnusedAction(): Action
    {
        return Action::make('deleteAllUnused')->label(__('admin.media.delete_unused'))->icon(Heroicon::OutlinedTrash)
            ->color('danger')->outlined()->size('sm')
            ->extraAttributes(['class' => 'admin-mobile-hidden'])
            ->requiresConfirmation()->modalDescription(__('admin.media.delete_unused_help'))
            ->action(fn () => MediaFileResource::notifyDeleted(app(MediaLibrary::class)->deleteUnused()));
    }

    /** Tlačidlá v lište tabuľky (pred triedením). */
    public function tableToolbarActions(): array
    {
        return [$this->deleteAllUnusedAction];
    }

    /** Dlaždica „Nahrajte súbory“ ako prvá v mriežke (F-Subory). */
    public function tableToolbarAfter(): View
    {
        return view('filament.media-upload-tile');
    }

    protected function getHeaderActions(): array
    {
        $t = fn (string $key, array $replace = []) => __('admin.media.'.$key, $replace);

        return [
            Action::make('sync')
                ->label($t('sync'))
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->tooltip($t('sync'))
                ->extraAttributes(['class' => 'admin-icon-tablet'])
                ->action(fn () => Notification::make()->success()->title($t('synced', ['count' => app(MediaLibrary::class)->sync()]))->send()),
            Action::make('upload')
                ->label($t('upload'))
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->schema([
                    FileUpload::make('files')
                        ->label($t('files'))
                        ->helperText($t('files_help'))
                        ->disk('public')
                        ->directory(MediaFile::DIRECTORY.'/'.now()->format('Y/m'))
                        ->multiple()
                        ->maxFiles(20)
                        ->maxSize(10240)
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'application/pdf'])
                        ->preserveFilenames(false)
                        ->storeFileNamesIn('original_names')
                        ->required(),
                ])
                ->action(function (array $data) use ($t): void {
                    foreach ((array) $data['files'] as $path) {
                        MediaFile::query()->create([
                            'path' => $path,
                            'name' => $data['original_names'][$path] ?? basename($path),
                            'uploaded_by' => auth()->id(),
                        ]);
                    }

                    Notification::make()->success()->title($t('uploaded', ['count' => count((array) $data['files'])]))->send();
                }),
        ];
    }
}
