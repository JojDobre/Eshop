<?php

namespace App\Filament\Pages;

use App\Core\Themes\Theme;
use App\Core\Themes\ThemeChecker;
use App\Core\Themes\ThemeFiles;
use App\Core\Themes\ThemeManager;
use App\Models\User;
use App\Settings\GeneralSettings;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Throwable;

/**
 * Editor súborov šablóny. Iba pre hlavného administrátora, predvolene vypnutý,
 * pred každou zmenou sa uloží záloha.
 */
class ThemeEditor extends Page
{
    protected static ?string $slug = 'themes/{theme}/editor';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.theme-editor';

    public string $theme = '';

    public ?string $file = null;

    public string $content = '';

    /** Výsledky kontroly sa zobrazia po kliknutí na Skontrolovať a po uložení. */
    public bool $checked = false;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isSuperAdmin() && self::enabled();
    }

    public static function enabled(): bool
    {
        try {
            return config('eshop.theme_editor') && app(GeneralSettings::class)->theme_editor_enabled;
        } catch (Throwable) {
            return false;
        }
    }

    public function mount(string $theme): void
    {
        $found = app(ThemeManager::class)->find($theme);
        abort_if($found === null || ! app(ThemeFiles::class)->canEdit($found), 404);

        $this->theme = $theme;
        $this->file = app(ThemeFiles::class)->files($found)[0] ?? null;
        $this->loadFile();
    }

    /** Názov v drobčekoch hornej lišty (stránka nie je v menu). */
    public static function getNavigationLabel(): string
    {
        $theme = app(ThemeManager::class)->find((string) request()->route('theme'));

        return __('admin.theme_editor.title', ['theme' => $theme?->title() ?? '']);
    }

    public function getTitle(): string
    {
        return __('admin.theme_editor.title', ['theme' => $this->themeModel()->title()]);
    }

    public function getHeading(): string|Htmlable
    {
        $parent = $this->themeModel()->parent;

        return RecordHeading::make($this->getTitle(), [
            $parent ? __('admin.theme_editor.child_of', ['parent' => app(ThemeManager::class)->find((string) $parent)?->title() ?? $parent]) : null,
        ], icon: 'heroicon-o-code-bracket');
    }

    public function themeModel(): Theme
    {
        return app(ThemeManager::class)->find($this->theme) ?? abort(404);
    }

    /**
     * Súbory zoskupené podľa priečinka (prvá časť cesty); súbory v koreni pod kľúčom ''.
     *
     * @return array<string, list<string>>
     */
    public function tree(): array
    {
        $tree = [];

        foreach (app(ThemeFiles::class)->files($this->themeModel()) as $path) {
            $directory = str_contains($path, '/') ? strstr($path, '/', true) : '';
            $tree[$directory][] = $path;
        }

        ksort($tree);

        return $tree;
    }

    /** @return array<string, string> značka zálohy => dátum */
    public function backups(): array
    {
        return $this->file ? app(ThemeFiles::class)->backups($this->themeModel(), $this->file) : [];
    }

    /** @return list<array{level: string, message: string}> */
    public function checkResults(): array
    {
        return $this->checked ? app(ThemeChecker::class)->check($this->themeModel()) : [];
    }

    public function openFile(string $path): void
    {
        if (in_array($path, app(ThemeFiles::class)->files($this->themeModel()), true)) {
            $this->file = $path;
            $this->loadFile();
        }
    }

    public function restoreBackup(string $stamp): void
    {
        if ($this->file === null) {
            return;
        }

        app(ThemeFiles::class)->restore($this->themeModel(), $this->file, $stamp);
        $this->loadFile();
        Notification::make()->success()->title(__('admin.theme_editor.restored'))->send();
    }

    public function loadFile(): void
    {
        $this->content = $this->file ? app(ThemeFiles::class)->read($this->themeModel(), $this->file) : '';
    }

    public function save(): void
    {
        if ($this->file === null) {
            return;
        }

        try {
            app(ThemeFiles::class)->write($this->themeModel(), $this->file, $this->content);
            $this->checked = true;
            Notification::make()->success()->title(__('admin.theme_editor.saved'))->send();
        } catch (Throwable $e) {
            Notification::make()->danger()->title(__('admin.theme_editor.save_failed'))->body($e->getMessage())->persistent()->send();
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('check')->label(__('admin.themes.check'))->icon(Heroicon::OutlinedCheck)->color('gray')
                ->action(fn () => $this->checked = true),
            Action::make('save')->label(__('admin.theme_editor.save'))->action(fn () => $this->save())->keyBindings(['mod+s'])
                ->disabled(fn () => $this->file === null),
        ];
    }

    /** Skopíruje súbor z rodičovskej šablóny, aby sa dal upraviť. */
    public function copyFromParentAction(): Action
    {
        $files = app(ThemeFiles::class);

        return Action::make('copyFromParent')->label(__('admin.theme_editor.copy'))->link()->icon(Heroicon::OutlinedDocumentDuplicate)
            ->visible(fn () => $this->themeModel()->parent !== null)
            ->modalDescription(__('admin.theme_editor.copy_help'))
            ->schema([
                Select::make('path')->label(__('admin.theme_editor.file'))
                    ->options(fn () => collect($files->parentFiles($this->themeModel()))->mapWithKeys(fn ($file) => [$file => $file])->all())
                    ->searchable()->required(),
            ])
            ->action(function (array $data) use ($files): void {
                $files->copyFromParent($this->themeModel(), $data['path']);
                $this->file = $data['path'];
                $this->loadFile();
            });
    }

    public function newFileAction(): Action
    {
        $files = app(ThemeFiles::class);

        return Action::make('newFile')->label(__('admin.theme_editor.new_short'))->link()->icon(Heroicon::Plus)
            ->modalHeading(__('admin.theme_editor.new_file'))
            ->schema([TextInput::make('path')->label(__('admin.theme_editor.path'))->helperText(__('admin.theme_editor.path_help'))->required()->maxLength(160)])
            ->action(function (array $data) use ($files): void {
                try {
                    $files->write($this->themeModel(), $data['path'], '');
                    $this->file = ltrim($data['path'], '/');
                    $this->loadFile();
                } catch (Throwable $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                }
            });
    }
}
