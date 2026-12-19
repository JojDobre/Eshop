<?php

namespace App\Filament\Pages;

use App\Core\Modules\Exceptions\ModuleException;
use App\Core\Modules\Module;
use App\Core\Modules\ModuleManager;
use App\Filament\AdminGroup;
use App\Filament\Pages\Settings\ManageFeatures;
use App\Filament\Tables\AdminColumns;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * Prehľad modulov so zapínaním a vypínaním.
 */
class Modules extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPuzzlePiece;

    protected static ?int $navigationSort = 95;

    protected static ?string $slug = 'system/modules';

    protected string $view = 'filament.pages.modules';

    /** Hlavička ako na zoznamoch (na telefóne nadpis vľavo, akcie ako okrúhle ikony vpravo). */
    public function getPageClasses(): array
    {
        return ['admin-list-page'];
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.modules.title');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminGroup::System;
    }

    public function getTitle(): string
    {
        return __('admin.modules.title');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('modules.manage') ?? false;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('features')
                // Na tablete kratší popis „Funkcie obchodu“ (F-T-Moduly), na telefóne iba ikona.
                ->label(new HtmlString('<span class="admin-tablet-hidden">'.e(__('admin.modules.manage_in_features')).'</span>'
                    .'<span class="admin-tablet-only">'.e(__('admin.features.title')).'</span>'))
                ->icon(Heroicon::OutlinedAdjustmentsHorizontal)->color('gray')
                ->extraAttributes(['class' => 'admin-icon-mobile'])->tooltip(__('admin.modules.manage_in_features'))
                ->visible(fn (): bool => ManageFeatures::canAccess())
                ->url(fn (): string => ManageFeatures::getUrl()),
        ];
    }

    /** Zvolená záložka: all / enabled / disabled / problem. */
    #[Url]
    public string $tab = 'all';

    public function getSubheading(): string|Htmlable|null
    {
        $counts = $this->tabCounts();

        $summary = __('admin.modules.summary', ['total' => $counts['all'], 'enabled' => $counts['enabled'], 'problems' => $counts['problem']]);

        // Na tablete a telefóne iba súhrn (F-T-Moduly).
        return new HtmlString(e($summary).'<span class="admin-mobile-hidden admin-tablet-hidden"> '.e(__('admin.modules.subheading')).'</span>');
    }

    /** @return array<string, int> počty modulov v záložkách */
    public function tabCounts(): array
    {
        $records = collect($this->moduleRecords());

        return [
            'all' => $records->count(),
            'enabled' => $records->filter(fn (array $record) => $this->inTab($record, 'enabled'))->count(),
            'disabled' => $records->filter(fn (array $record) => $this->inTab($record, 'disabled'))->count(),
            'problem' => $records->filter(fn (array $record) => $this->inTab($record, 'problem'))->count(),
        ];
    }

    public function updatedTab(): void
    {
        $this->resetTable();
    }

    /** @param  array<string, mixed>  $record */
    private function inTab(array $record, string $tab): bool
    {
        return match ($tab) {
            'enabled' => $record['enabled'] || $record['core'],
            'disabled' => ! $record['enabled'] && ! $record['core'],
            'problem' => $record['problem'] !== null,
            default => true,
        };
    }

    /** Na telefóne záložky pod vyhľadávaním (F-M-Moduly). */
    public function tableToolbarAfter(): View
    {
        return view('filament.pages.partials.modules-tabs', ['class' => 'admin-mobile-only admin-modules-tabs-mobile']);
    }

    public function isSafeMode(): bool
    {
        return app(ModuleManager::class)->isSafeMode();
    }

    public function table(Table $table): Table
    {
        return $table
            ->extraAttributes(['class' => 'admin-mrow-actions'])
            ->records(fn (?string $search) => collect($this->moduleRecords())
                ->filter(fn (array $record) => $this->inTab($record, $this->tab))
                ->filter(fn (array $record) => blank($search) || str_contains(mb_strtolower($record['title'].' '.$record['key'].' '.$record['description']), mb_strtolower($search)))
                ->all())
            ->searchable()
            ->searchPlaceholder(__('admin.modules.search'))
            ->columns([
                // Telefón (F-M-Moduly): dlaždica, názov a „stav · verzia“.
                AdminColumns::mobileRow(
                    tile: fn (array $record) => ['bg' => '#f3f4f6', 'fg' => '#4b5563', 'icon' => \Filament\Support\generate_icon_html(Heroicon::OutlinedPuzzlePiece)?->toHtml()],
                    title: fn (array $record) => $record['title'],
                    meta: fn (array $record) => __('admin.modules.'.$record['status']).' · '.$record['version'],
                    warnings: fn (array $record) => $record['problem'] ? [['text' => $record['problem']]] : [],
                ),
                ViewColumn::make('icon_tile')->label('')
                    ->state(Heroicon::OutlinedPuzzlePiece)
                    ->view('filament.tables.icon-tile')
                    ->width('1%')
                    ->extraCellAttributes(['data-mobile' => 'hidden']),
                ViewColumn::make('title')
                    ->label(__('admin.modules.module'))
                    ->view('filament.tables.module-title')
                    ->extraCellAttributes(['data-mobile' => 'hidden']),
                TextColumn::make('version')
                    ->label(__('admin.modules.version'))
                    ->fontFamily(FontFamily::Mono)
                    ->size('sm')
                    ->extraCellAttributes(['data-mobile' => 'hidden']),
                TextColumn::make('requires')
                    ->label(__('admin.modules.requires'))
                    ->placeholder('—')
                    ->badge()
                    ->color('gray')
                    ->visibleFrom('xl'),
                TextColumn::make('status')
                    ->label(__('admin.modules.status'))
                    ->formatStateUsing(fn (string $state) => new HtmlString('<span class="admin-pill admin-pill-dot is-'.match ($state) {
                        'enabled' => 'success',
                        'core' => 'info',
                        'problem' => 'danger',
                        default => 'gray',
                    }.'">'.e(__('admin.modules.'.$state)).'</span>'))
                    ->tooltip(fn (array $record) => $record['problem'])
                    ->extraCellAttributes(['data-mobile' => 'hidden']),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('enable')
                        ->label(__('admin.modules.enable'))
                        ->visible(fn (array $record) => $this->isSafeMode() && ! $record['core'] && ! $record['enabled'])
                        ->action(fn (array $record) => $this->toggle($record['key'], true)),
                    Action::make('disable')
                        ->label(__('admin.modules.disable'))
                        ->color('danger')
                        ->requiresConfirmation()
                        ->visible(fn (array $record) => $this->isSafeMode() && ! $record['core'] && $record['enabled'])
                        ->action(fn (array $record) => $this->toggle($record['key'], false)),
                ])->icon(Heroicon::EllipsisHorizontal)->color('gray')
                    // Bežne sa moduly zapínajú v Nastavenia → Funkcie; tu iba v núdzovom režime (po chybe modulu).
                    ->visible(fn () => $this->isSafeMode()),
            ])
            ->paginated(false);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function moduleRecords(): array
    {
        $manager = app(ModuleManager::class);

        return collect($manager->all())
            ->mapWithKeys(fn (Module $module) => [$module->name => [
                'key' => $module->name,
                'title' => $module->title(),
                'description' => $module->description(),
                'version' => $module->version,
                'requires' => array_map(
                    fn (string $name) => $manager->find($name)?->title() ?? $name,
                    array_keys($module->requiredModules),
                ) ?: null,
                'core' => $module->core,
                'enabled' => $manager->isEnabled($module->name),
                'problem' => $manager->problem($module->name),
                'status' => match (true) {
                    $manager->problem($module->name) !== null => 'problem',
                    $module->core => 'core',
                    $manager->isEnabled($module->name) => 'enabled',
                    default => 'disabled',
                },
            ]])
            ->all();
    }

    private function toggle(string $name, bool $enable): void
    {
        $manager = app(ModuleManager::class);
        $title = $manager->find($name)?->title() ?? $name;

        try {
            $enable ? $manager->enable($name) : $manager->disable($name);
        } catch (ModuleException $e) {
            Notification::make()
                ->danger()
                ->title(__('admin.modules.error_notification'))
                ->body($this->explain($e, $manager))
                ->send();

            return;
        }

        Notification::make()
            ->success()
            ->title(__($enable ? 'admin.modules.enabled_notification' : 'admin.modules.disabled_notification', ['module' => $title]))
            ->send();

        // Zmena sa prejaví pri ďalšej požiadavke (moduly sa načítavajú pri štarte aplikácie).
        $this->redirect(static::getUrl());
    }

    private function explain(ModuleException $e, ModuleManager $manager): string
    {
        $titles = implode(', ', array_map(fn (string $name) => $manager->find($name)?->title() ?? $name, $e->related));

        return match ($e->reason) {
            ModuleException::MISSING_DEPENDENCIES => __('admin.modules.missing_dependencies', ['modules' => $titles]),
            ModuleException::HAS_DEPENDENTS => __('admin.modules.has_dependents', ['modules' => $titles]),
            ModuleException::CORE_MODULE => __('admin.modules.core_module'),
            ModuleException::INCOMPATIBLE => __('admin.modules.incompatible'),
            default => $e->getMessage(),
        };
    }
}
