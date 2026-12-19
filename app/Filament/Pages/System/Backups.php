<?php

namespace App\Filament\Pages\System;

use App\Core\Backup\BackupManager;
use App\Core\Backup\BackupRestorer;
use App\Core\Backup\BackupRunner;
use App\Core\Backup\BackupVerifier;
use App\Core\Backup\GoogleDrive;
use App\Core\Backup\RemoteBackups;
use App\Filament\AdminGroup;
use App\Filament\Tables\AdminColumns;
use App\Http\Controllers\Admin\GoogleDriveCallbackController;
use App\Settings\SystemSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;
use UnitEnum;

/**
 * Zálohy obchodu: ručné vytvorenie, stiahnutie, mazanie a nastavenie automatických záloh.
 */
class Backups extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static ?int $navigationSort = 91;

    protected static ?string $slug = 'system/backups';

    protected string $view = 'filament.pages.system.backups';

    /** Hlavička ako na zoznamoch (na telefóne nadpis vľavo, akcie ako okrúhle ikony vpravo). */
    public function getPageClasses(): array
    {
        return ['admin-list-page'];
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.backups.title');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminGroup::System;
    }

    public function getTitle(): string
    {
        return __('admin.backups.title');
    }

    public function getSubheading(): ?string
    {
        return __('admin.backups.subheading');
    }

    /**
     * Súhrn nad zoznamom: posledná záloha, výsledok kontroly a externá kópia.
     *
     * @return array<string, mixed>
     */
    /** @var array<string, mixed> */
    public ?array $settingsData = [];

    public function mount(): void
    {
        $settings = app(SystemSettings::class);
        $this->settingsForm->fill([
            'backups_enabled' => $settings->backups_enabled,
            'backups_frequency' => $settings->backups_frequency,
            'backups_keep' => $settings->backups_keep,
            'backups_include_files' => $settings->backups_include_files,
        ]);
    }

    /**
     * Nastavenia záloh priamo v karte (ako v návrhu): každá zmena sa uloží hneď.
     * Vzdialené úložisko sa nastavuje tlačidlom v karte Externé úložisko.
     */
    public function settingsForm(Schema $schema): Schema
    {
        $t = fn (string $key) => __('admin.backups.'.$key);
        $save = fn (string $key) => fn ($state) => $this->saveSetting($key, $state);

        return $schema->statePath('settingsData')->components([
            Toggle::make('backups_enabled')->label($t('enabled'))->helperText($t('enabled_help'))
                ->extraFieldWrapperAttributes(['class' => 'admin-toggle-end'])->live()->afterStateUpdated($save('backups_enabled')),
            Select::make('backups_frequency')->label($t('frequency'))->selectablePlaceholder(false)->native(false)
                ->options(['daily' => $t('frequency_daily'), 'weekly' => $t('frequency_weekly')])
                ->live()->afterStateUpdated($save('backups_frequency')),
            TextInput::make('backups_keep')->label($t('keep'))->integer()->minValue(1)->maxValue(60)->required()
                ->extraFieldWrapperAttributes(['class' => 'admin-field-narrow'])
                ->live(onBlur: true)->afterStateUpdated($save('backups_keep')),
            Toggle::make('backups_include_files')->label($t('include_files_toggle'))
                ->extraFieldWrapperAttributes(['class' => 'admin-toggle-end'])->live()->afterStateUpdated($save('backups_include_files')),
            TextInput::make('backups_password')->label($t('password'))->helperText($t('password_help'))
                ->password()->revealable()->maxLength(100)->placeholder(fn () => filled(app(SystemSettings::class)->backups_password) ? '••••••••' : null)
                ->live(onBlur: true)->afterStateUpdated($save('backups_password')),
        ]);
    }

    private function saveSetting(string $key, mixed $value): void
    {
        $settings = app(SystemSettings::class);

        // Prázdne heslo = ponechať uložené heslo.
        if ($key === 'backups_password' && blank($value)) {
            return;
        }

        if ($key === 'backups_keep' && ((int) $value < 1 || (int) $value > 60)) {
            return;
        }

        $settings->{$key} = match ($key) {
            'backups_enabled', 'backups_include_files' => (bool) $value,
            'backups_keep' => (int) $value,
            default => (string) $value,
        };
        $settings->save();

        if ($key === 'backups_password') {
            $this->settingsData['backups_password'] = null;
        }

        Notification::make()->success()->title(__('admin.backups.setting_saved'))->send();
    }

    public function overview(): array
    {
        $settings = app(SystemSettings::class);
        $last = collect(app(BackupManager::class)->all())->first();
        $check = $settings->backups_last_check;
        $remote = $settings->backups_remote;

        return [
            'last' => $last ? $last['created_at']->diffForHumans().' · '.Number::fileSize($last['size'], 1) : __('admin.backups.never'),
            'check' => $check === null ? null : ['ok' => $check['ok'], 'text' => $check['ok'] ? __('admin.backups.check_ok_short', ['date' => Carbon::parse($check['checked_at'])->format('j. n.')]) : $check['message']],
            'checked_name' => $check['name'] ?? null,
            'remote' => $remote === 'none' ? null : ($remote === 'gdrive' ? 'Google Disk' : strtoupper($remote)),
            'remote_detail' => match (true) {
                $remote === 'none' => __('admin.backups.remote_disabled'),
                $remote === 'gdrive' => filled($settings->backups_gdrive_refresh_token)
                    ? __('admin.backups.gdrive_status_connected', ['account' => $settings->backups_gdrive_account ?: 'Google'])
                    : __('admin.backups.gdrive_status_disconnected'),
                default => trim(($settings->backups_remote_host ?: $settings->backups_remote_bucket).' '.$settings->backups_remote_root),
            },
            'settings' => [
                __('admin.backups.enabled') => $settings->backups_enabled ? __('admin.backups.frequency_'.$settings->backups_frequency) : __('admin.backups.off'),
                __('admin.backups.keep') => $settings->backups_keep,
                __('admin.backups.include_files_short') => $settings->backups_include_files ? __('admin.backups.yes') : __('admin.backups.no'),
                __('admin.backups.password') => filled($settings->backups_password) ? __('admin.backups.password_set') : __('admin.backups.password_none'),
            ],
        ];
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('system.manage') ?? false;
    }

    public function table(Table $table): Table
    {
        $t = fn (string $key) => __('admin.backups.'.$key);

        return $table
            ->extraAttributes(['class' => 'admin-mrow-actions'])
            ->records(fn () => collect(app(BackupManager::class)->all())->keyBy('name')->all())
            ->columns([
                // Telefón (F-M-Zalohy): dátum ako názov a „veľkosť · stav kontroly“ pod ním.
                AdminColumns::mobileRow(
                    tile: fn () => ['bg' => '#f3f4f6', 'fg' => '#4b5563', 'icon' => \Filament\Support\generate_icon_html(Heroicon::OutlinedDocument)?->toHtml()],
                    title: fn (array $record) => $record['created_at']->isToday() || $record['created_at']->isYesterday()
                        ? Str::ucfirst($record['created_at']->calendar()) : $record['created_at']->format('j. n. Y H:i'),
                    meta: fn (array $record) => Number::fileSize($record['size'], 1)
                        .($this->overview()['checked_name'] === $record['name'] ? ' · '.__((app(SystemSettings::class)->backups_last_check['ok'] ?? false) ? 'admin.backups.checked' : 'admin.backups.check_failed') : ''),
                ),
                ViewColumn::make('icon_tile')->label('')->state(Heroicon::OutlinedDocument)
                    ->view('filament.tables.icon-tile')->width('1%')->extraCellAttributes(['data-mobile' => 'hidden']),
                ViewColumn::make('name')->label($t('backup'))->view('filament.tables.backup-name')
                    ->viewData(['checked' => $this->overview()['checked_name'], 'ok' => app(SystemSettings::class)->backups_last_check['ok'] ?? false])
                    ->extraCellAttributes(['data-mobile' => 'hidden']),
                TextColumn::make('size')->label($t('size'))->formatStateUsing(fn (int $state) => Number::fileSize($state, 1))->alignEnd()
                    ->extraCellAttributes(['data-mobile' => 'hidden']),
            ])
            ->recordActions([
                Action::make('download')->label($t('download'))->icon(Heroicon::OutlinedArrowDownTray)->button()->color('gray')->size('sm')->extraAttributes(['class' => 'admin-mobile-hidden'])
                    ->action(fn (array $record): BinaryFileResponse => response()->download(app(BackupManager::class)->path($record['name']))),
                ActionGroup::make([
                    Action::make('verify')->label($t('verify'))->icon(Heroicon::OutlinedShieldCheck)
                        ->action(function (array $record) use ($t): void {
                            $result = app(BackupVerifier::class)->verify($record['name']);
                            Notification::make()->{$result['ok'] ? 'success' : 'danger'}()->title($t($result['ok'] ? 'check_passed' : 'check_failed'))->body($result['message'])->send();
                        }),
                    Action::make('restore')->label($t('restore'))->icon(Heroicon::OutlinedArrowUturnLeft)->color('warning')
                        ->modalDescription($t('restore_warning'))
                        ->schema([
                            Toggle::make('with_files')->label($t('restore_files'))->default(true),
                            TextInput::make('confirm')->label($t('restore_confirm'))->required()->in([$t('restore_word')]),
                        ])
                        ->action(function (array $record, array $data) use ($t): void {
                            @set_time_limit(0);

                            try {
                                $result = app(BackupRestorer::class)->restore($record['name'], (bool) $data['with_files']);
                            } catch (Throwable $e) {
                                report($e);
                                Notification::make()->danger()->title($t('restore_failed'))->body($e->getMessage())->persistent()->send();

                                return;
                            }

                            Notification::make()->success()->title($t('restored'))->body($t('restored_body', ['safety' => $result['safety_backup'] ?? '–']))->persistent()->send();
                            $this->redirect(self::getUrl());
                        }),
                    Action::make('delete')->label($t('delete'))->icon(Heroicon::OutlinedTrash)->color('danger')->requiresConfirmation()
                        ->action(function (array $record) use ($t): void {
                            app(BackupManager::class)->delete($record['name']);
                            Notification::make()->success()->title($t('deleted'))->send();
                        }),
                ])->icon(Heroicon::EllipsisHorizontal)->color('gray'),
            ])
            ->emptyStateHeading($t('empty'))
            ->paginated(false);
    }

    protected function getHeaderActions(): array
    {
        return [$this->uploadAction(), $this->createAction()];
    }

    public function settingsAction(): Action
    {
        $t = fn (string $key) => __('admin.backups.'.$key);

        return Action::make('settings')
            ->label($t('remote_settings'))
            ->icon(Heroicon::OutlinedCog6Tooth)
            ->color('gray')
            ->fillForm(fn () => collect(app(SystemSettings::class)->toArray())->except(['backups_last_check', 'backups_password', 'backups_remote_password', 'backups_gdrive_client_secret', 'backups_gdrive_refresh_token'])->all())
            ->schema([
                Section::make()->columns(2)->schema([
                    Toggle::make('backups_enabled')->label($t('enabled'))->helperText($t('enabled_help'))->columnSpanFull(),
                    Select::make('backups_frequency')->label($t('frequency'))->selectablePlaceholder(false)
                        ->options(['daily' => $t('frequency_daily'), 'weekly' => $t('frequency_weekly')]),
                    TextInput::make('backups_keep')->label($t('keep'))->integer()->minValue(1)->maxValue(60)->required(),
                    Toggle::make('backups_include_files')->label($t('include_files')),
                    TextInput::make('backups_password')->label($t('password'))->helperText($t('password_help'))->password()->revealable()->maxLength(100),
                ]),
                Section::make($t('remote'))->description($t('remote_help'))->columns(2)->schema([
                    Select::make('backups_remote')->label($t('remote_type'))->selectablePlaceholder(false)->live()
                        ->options(['none' => $t('remote_none'), 'gdrive' => 'Google Disk', 'ftp' => 'FTP', 'sftp' => 'SFTP', 's3' => $t('remote_s3')]),
                    TextInput::make('backups_remote_keep')->label($t('keep'))->integer()->minValue(1)->maxValue(365),
                    Placeholder::make('gdrive_guide')->hiddenLabel()->columnSpanFull()
                        ->content(fn () => new HtmlString(__('admin.backups.gdrive_guide', ['uri' => e(GoogleDrive::redirectUri())])))
                        ->visible(fn ($get) => $get('backups_remote') === 'gdrive'),
                    TextInput::make('backups_gdrive_client_id')->label('Client ID')->columnSpanFull()->visible(fn ($get) => $get('backups_remote') === 'gdrive'),
                    TextInput::make('backups_gdrive_client_secret')->label('Client Secret')->helperText($t('secret_keep'))->password()->revealable()
                        ->columnSpanFull()->visible(fn ($get) => $get('backups_remote') === 'gdrive'),
                    TextInput::make('backups_remote_host')->label($t('remote_host'))->visible(fn ($get) => in_array($get('backups_remote'), ['ftp', 'sftp'], true)),
                    TextInput::make('backups_remote_port')->label($t('remote_port'))->integer()->visible(fn ($get) => in_array($get('backups_remote'), ['ftp', 'sftp'], true)),
                    TextInput::make('backups_remote_bucket')->label($t('remote_bucket'))->visible(fn ($get) => $get('backups_remote') === 's3'),
                    TextInput::make('backups_remote_region')->label($t('remote_region'))->placeholder('eu-central-1')->visible(fn ($get) => $get('backups_remote') === 's3'),
                    TextInput::make('backups_remote_endpoint')->label($t('remote_endpoint'))->helperText($t('remote_endpoint_help'))->url()->visible(fn ($get) => $get('backups_remote') === 's3'),
                    TextInput::make('backups_remote_username')->label(fn ($get) => $t($get('backups_remote') === 's3' ? 'remote_key' : 'remote_username'))->visible(fn ($get) => ! in_array($get('backups_remote'), ['none', 'gdrive'], true)),
                    TextInput::make('backups_remote_password')->label(fn ($get) => $t($get('backups_remote') === 's3' ? 'remote_secret' : 'remote_password'))->helperText($t('secret_keep'))
                        ->password()->revealable()->visible(fn ($get) => ! in_array($get('backups_remote'), ['none', 'gdrive'], true)),
                    TextInput::make('backups_remote_root')->label(fn ($get) => $t($get('backups_remote') === 'gdrive' ? 'gdrive_folder' : 'remote_root'))
                        ->placeholder(fn ($get) => $get('backups_remote') === 'gdrive' ? 'eshop-zalohy' : 'zalohy/eshop')->visible(fn ($get) => $get('backups_remote') !== 'none'),
                ]),
            ])
            ->action(function (array $data) use ($t): void {
                $settings = app(SystemSettings::class);

                // Prázdne heslo znamená „ponechať uložené“ (heslá sa do formulára nevypisujú).
                foreach (['backups_password', 'backups_remote_password', 'backups_gdrive_client_secret'] as $secret) {
                    if (blank($data[$secret] ?? null)) {
                        unset($data[$secret]);
                    }
                }

                // Zmena priečinka alebo klienta vytvorí na Disku nový priečinok.
                if (($data['backups_remote_root'] ?? null) !== $settings->backups_remote_root || ($data['backups_gdrive_client_id'] ?? null) !== $settings->backups_gdrive_client_id) {
                    $data['backups_gdrive_folder_id'] = null;
                }

                unset($data['backups_gdrive_refresh_token'], $data['backups_gdrive_account']);

                $settings->fill([
                    ...collect($data)->only(array_keys($settings->toArray()))->all(),
                    'backups_enabled' => (bool) $data['backups_enabled'],
                    'backups_include_files' => (bool) $data['backups_include_files'],
                    'backups_keep' => (int) $data['backups_keep'],
                    'backups_remote_keep' => (int) ($data['backups_remote_keep'] ?? 14),
                    'backups_remote_port' => filled($data['backups_remote_port'] ?? null) ? (int) $data['backups_remote_port'] : null,
                ])->save();
                Notification::make()->success()->title($t('settings_saved'))->send();
            });
    }

    public function connectGoogleAction(): Action
    {
        $t = fn (string $key) => __('admin.backups.'.$key);

        return Action::make('connectGoogle')
            ->label(fn () => app(GoogleDrive::class)->isConnected() ? $t('gdrive_reconnect') : $t('gdrive_connect'))
            ->icon(Heroicon::OutlinedLink)
            ->color(fn () => app(GoogleDrive::class)->isConnected() ? 'gray' : 'primary')
            ->visible(fn (): bool => app(RemoteBackups::class)->usesGoogleDrive() && app(GoogleDrive::class)->hasCredentials())
            ->action(function (): void {
                $state = Str::random(40);
                session()->put(GoogleDriveCallbackController::STATE_KEY, $state);
                $this->redirect(app(GoogleDrive::class)->authorizationUrl($state));
            });
    }

    public function disconnectGoogleAction(): Action
    {
        $t = fn (string $key) => __('admin.backups.'.$key);

        return Action::make('disconnectGoogle')
            ->label($t('gdrive_disconnect'))
            ->icon(Heroicon::OutlinedXMark)
            ->color('danger')->link()
            ->visible(fn (): bool => app(RemoteBackups::class)->usesGoogleDrive() && app(GoogleDrive::class)->isConnected())
            ->requiresConfirmation()
            ->modalDescription(fn () => $t('gdrive_disconnect_confirm'))
            ->action(function () use ($t): void {
                app(GoogleDrive::class)->disconnect();
                Notification::make()->success()->title($t('gdrive_disconnected'))->send();
            });
    }

    public function testRemoteAction(): Action
    {
        $t = fn (string $key) => __('admin.backups.'.$key);

        return Action::make('testRemote')
            ->label($t('remote_test'))
            ->icon(Heroicon::OutlinedSignal)
            ->color('gray')
            ->visible(fn (): bool => app(RemoteBackups::class)->enabled())
            ->action(function () use ($t): void {
                try {
                    app(RemoteBackups::class)->test();
                    Notification::make()->success()->title($t('remote_ok'))->send();
                } catch (Throwable $e) {
                    Notification::make()->danger()->title($t('remote_failed'))->body($e->getMessage())->persistent()->send();
                }
            });
    }

    public function uploadAction(): Action
    {
        $t = fn (string $key) => __('admin.backups.'.$key);

        // Nahratie zálohy z iného hostingu (obnova na čistej inštalácii).
        return Action::make('upload')
            ->label($t('upload'))
            ->icon(Heroicon::OutlinedArrowUpTray)
            ->extraAttributes(['class' => 'admin-icon-mobile'])->tooltip($t('upload'))
            ->color('gray')
            ->schema([
                FileUpload::make('file')->label($t('file'))->disk('local')->directory('backup-uploads')
                    ->acceptedFileTypes(['application/zip', 'application/x-zip-compressed'])->maxSize(2_000_000)->required(),
            ])
            ->action(function (array $data) use ($t): void {
                $source = storage_path('app/private/'.$data['file']);
                File::ensureDirectoryExists(app(BackupManager::class)->directory());
                File::move($source, app(BackupManager::class)->directory().'/eshop-'.now()->format('Y-m-d-His').'.zip');
                Notification::make()->success()->title($t('uploaded'))->send();
            });
    }

    public function createAction(): Action
    {
        $t = fn (string $key) => __('admin.backups.'.$key);

        return Action::make('create')
            ->label($t('create'))
            ->icon(Heroicon::OutlinedPlus)
            // Telefón (F-M-Zalohy): okrúhle tlačidlo +.
            ->extraAttributes(['class' => 'admin-icon-mobile'])->tooltip($t('create'))
            ->action(function () use ($t): void {
                @set_time_limit(300);

                try {
                    $result = app(BackupRunner::class)->run();
                } catch (Throwable $e) {
                    report($e);
                    Notification::make()->danger()->title($t('failed'))->body($e->getMessage())->persistent()->send();

                    return;
                }

                Notification::make()->{$result['check']['ok'] ? 'success' : 'warning'}()->title($t('created', ['name' => $result['name']]))
                    ->body($result['check']['message'].($result['remote'] === null ? '' : ' '.$t($result['remote'] ? 'remote_uploaded' : 'remote_failed')))->send();
            });
    }
}
