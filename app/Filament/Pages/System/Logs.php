<?php

namespace App\Filament\Pages\System;

use App\Core\System\LogReader;
use App\Filament\AdminGroup;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Number;
use Livewire\Attributes\Url;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use UnitEnum;

/**
 * Prehliadač chýb a udalostí z logov (bez prístupu na FTP).
 */
class Logs extends Page implements HasTable
{
    use InteractsWithTable;

    private const LEVELS = ['emergency', 'alert', 'critical', 'error', 'warning', 'notice', 'info', 'debug'];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentMagnifyingGlass;

    protected static ?int $navigationSort = 92;

    protected static ?string $slug = 'system/logs';

    protected string $view = 'filament.pages.system.logs';

    /** Hlavička ako na zoznamoch (na telefóne nadpis vľavo, akcie ako okrúhle ikony vpravo). */
    public function getPageClasses(): array
    {
        return ['admin-list-page'];
    }

    /** Skupiny záložiek podľa úrovne. */
    private const TABS = [
        'errors' => ['emergency', 'alert', 'critical', 'error'],
        'warnings' => ['warning'],
        'info' => ['notice', 'info'],
    ];

    #[Url]
    public string $tab = 'all';

    /** Vybraný záznam zobrazený v paneli vpravo. */
    public ?string $selected = null;

    public static function getNavigationLabel(): string
    {
        return __('admin.logs.title');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminGroup::System;
    }

    public function getTitle(): string
    {
        return __('admin.logs.title');
    }

    public function getSubheading(): ?string
    {
        return __('admin.logs.intro', ['size' => Number::fileSize(app(LogReader::class)->totalSize(), 1)]);
    }

    /** @return array<string, int> */
    public function tabCounts(): array
    {
        $levels = collect(app(LogReader::class)->entries())->countBy('level');
        $counts = ['all' => $levels->sum()];

        foreach (self::TABS as $tab => $group) {
            $counts[$tab] = $levels->only($group)->sum();
        }

        return $counts;
    }

    public function updatedTab(): void
    {
        $this->selected = null;
        $this->resetTable();
    }

    /** @return array{id: string, date: mixed, level: string, message: string, details: string}|null */
    public function selectedEntry(): ?array
    {
        return $this->selected === null ? null : collect(app(LogReader::class)->entries())->firstWhere('id', $this->selected);
    }

    public static function levelTone(string $level): string
    {
        return match ($level) {
            'emergency', 'alert', 'critical', 'error' => 'danger',
            'warning' => 'warning',
            'info', 'notice' => 'info',
            default => 'gray',
        };
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('system.manage') ?? false;
    }

    public function table(Table $table): Table
    {
        $t = fn (string $key) => __('admin.logs.'.$key);

        return $table
            ->records(fn (array $filters, ?string $search) => collect(app(LogReader::class)->entries(level: $filters['level']['value'] ?? null))
                ->filter(fn (array $entry) => $this->tab === 'all' || in_array($entry['level'], self::TABS[$this->tab] ?? [], true))
                ->filter(fn (array $entry) => blank($search) || str_contains(mb_strtolower($entry['message']), mb_strtolower($search)))
                ->keyBy('id')->all())
            ->searchable()
            ->searchPlaceholder($t('search'))
            // Telefón (F-M-Logy): úroveň vľavo, správa a pod ňou čas.
            ->extraAttributes(['class' => 'admin-logs-table'])
            ->columns([
                TextColumn::make('date')->label($t('date'))->dateTime('j. n. Y H:i:s')->fontFamily(FontFamily::Mono)->size('sm')->color('gray'),
                TextColumn::make('level')->label($t('level'))
                    ->formatStateUsing(fn (string $state) => new HtmlString('<span class="admin-level is-'.self::levelTone($state).'">'.e($state).'</span>')),
                TextColumn::make('message')->label($t('message'))->wrap()->lineClamp(2),
            ])
            ->recordAction('select')
            ->recordClasses(fn (array $record) => $record['id'] === $this->selected ? 'admin-row-selected' : null)
            ->filters([
                SelectFilter::make('level')->label($t('level'))->options(array_combine(self::LEVELS, self::LEVELS)),
            ])
            ->recordActions([
                Action::make('select')->hiddenLabel()->icon(Heroicon::ChevronRight)->color('gray')
                    ->action(fn (array $record) => $this->selected = $record['id']),
                Action::make('detail')->extraAttributes(['class' => 'hidden'])->label($t('detail'))->icon(Heroicon::OutlinedEye)
                    ->modalHeading(fn (array $record) => strtoupper($record['level']).' · '.$record['date']?->format('j. n. Y H:i:s'))
                    ->modalContent(fn (array $record): View => view('filament.pages.system.log-detail', ['details' => $record['details']]))
                    ->modalSubmitAction(false)
                    ->modalWidth('5xl'),
            ])
            ->emptyStateHeading($t('empty'))
            ->paginated([25, 50, 100]);
    }

    protected function getHeaderActions(): array
    {
        $t = fn (string $key) => __('admin.logs.'.$key);

        return [
            Action::make('download')
                ->label($t('download'))
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->extraAttributes(['class' => 'admin-mobile-hidden'])
                ->visible(fn () => app(LogReader::class)->files() !== [])
                ->action(fn (): BinaryFileResponse => response()->download(app(LogReader::class)->files()[0])),
            Action::make('clear')
                ->label($t('clear'))
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->outlined()
                ->extraAttributes(['class' => 'admin-icon-mobile'])->tooltip($t('clear'))
                ->requiresConfirmation()
                ->action(function () use ($t): void {
                    app(LogReader::class)->clear();
                    Notification::make()->success()->title($t('cleared'))->send();
                }),
        ];
    }

    /** V menu pod položkou „SystemStatusPage“ (zobrazí sa po jej otvorení), aby bolo hlavné menu krátke. */
    public static function getNavigationParentItem(): ?string
    {
        return SystemStatusPage::getNavigationLabel();
    }
}
