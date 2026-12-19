<?php

namespace Modules\Translator\Filament\Pages;

use App\Core\Content\ShopLocales;
use App\Core\Content\TranslatableModels;
use App\Filament\AdminGroup;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Modules\Translator\MachineTranslationService;
use Modules\Translator\TranslationQueue;
use UnitEnum;

/**
 * Hromadný preklad všetkého, čo v jazyku chýba. Preklad beží po dávkach: na tejto stránke,
 * kým je otvorená, a cez plánovač aj po jej zatvorení.
 */
class BulkTranslation extends Page implements HasSchemas
{
    use InteractsWithSchemas;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLanguage;

    protected static ?int $navigationSort = 95;

    protected static ?string $slug = 'translations';

    protected string $view = 'translator::filament.bulk-translation';

    /** Hlavička ako na zoznamoch (na telefóne nadpis vľavo, akcie ako okrúhle ikony vpravo). */
    public function getPageClasses(): array
    {
        return ['admin-list-page'];
    }

    /** @var array<string, mixed> */
    public ?array $data = [];

    /** @var array{records: int, characters: int}|null */
    public ?array $estimate = null;

    public static function getNavigationLabel(): string
    {
        return __('translator::admin.bulk.title');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminGroup::Content;
    }

    public function getTitle(): string
    {
        return __('translator::admin.bulk.title');
    }

    public static function canAccess(): bool
    {
        return (bool) (auth()->user()?->can('translations.manage') || auth()->user()?->can('settings.manage'));
    }

    public static function shouldRegisterNavigation(): bool
    {
        return app(ShopLocales::class)->isMultilingual();
    }

    /** @var array<string, array{total: int, missing: int, characters: int}> prehľad pre zvolený jazyk */
    public array $overview = [];

    public function mount(): void
    {
        $this->form->fill([
            'locale' => collect(app(ShopLocales::class)->enabled())->skip(1)->first(),
            'models' => array_keys(app(TranslatableModels::class)->all()),
        ]);
        $this->refreshOverview();
    }

    /** Na tablete a telefóne kratší podnadpis (F-T-Preklad). */
    public function getSubheading(): string|Htmlable|null
    {
        return new HtmlString('<span class="admin-mobile-hidden admin-tablet-hidden">'.e(__('translator::admin.bulk.subheading')).'</span>'
            .'<span class="admin-desktop-hidden">'.e(__('translator::admin.bulk.subheading_short')).'</span>');
    }

    /** Prepočíta prehľad pre zvolený jazyk a odhad pre zvolený obsah. */
    public function refreshOverview(): void
    {
        $locale = $this->data['locale'] ?? null;
        $this->overview = $locale ? app(TranslationQueue::class)->overview(array_keys(app(TranslatableModels::class)->all()), $locale) : [];
        $this->updateEstimate();
    }

    private function updateEstimate(): void
    {
        $selected = array_intersect_key($this->overview, array_flip((array) ($this->data['models'] ?? [])));

        $this->estimate = $this->overview === [] ? null : [
            'records' => array_sum(array_column($selected, 'missing')),
            'characters' => array_sum(array_column($selected, 'characters')),
        ];
    }

    public function form(Schema $schema): Schema
    {
        $t = fn (string $key) => __('translator::admin.bulk.'.$key);
        $locales = app(ShopLocales::class);

        return $schema->statePath('data')->components([
            Section::make($t('what'))->schema([
                ToggleButtons::make('locale')->label($t('locale'))->inline()->grouped()->required()->markAsRequired(false)->live()
                    ->options(collect($locales->enabled())->skip(1)->mapWithKeys(fn ($locale) => [$locale => $locales->label($locale)])->all())
                    ->afterStateUpdated(fn () => $this->refreshOverview()),
                View::make('translator::filament.overview-head'),
                CheckboxList::make('models')->hiddenLabel()->required()->live()->allowHtml()
                    ->options(fn () => collect(app(TranslatableModels::class)->all())->map(fn ($label, $model) => $this->overviewRow($model, $label))->all())
                    ->afterStateUpdated(fn () => $this->updateEstimate())
                    ->extraAttributes(['class' => 'admin-overview-list']),
            ]),
        ]);
    }

    /** Riadok prehľadu: názov, počet záznamov, koľko chýba a počet znakov. */
    private function overviewRow(string $model, string $label): HtmlString
    {
        $row = $this->overview[$model] ?? null;
        $t = fn (string $key, array $replace = []) => __('translator::admin.bulk.'.$key, $replace);
        $missing = $row === null ? '' : ($row['missing'] > 0
            ? '<span class="admin-text-warning">'.e($t('missing', ['count' => $row['missing']])).'</span>'
            : '<span class="admin-text-success">'.e($t('all_done')).'</span>');

        return new HtmlString('<span class="admin-overview-row"><strong>'.e($label).'</strong>'
            .'<span>'.($row ? e(trans_choice('translator::admin.bulk.records', $row['total'], ['count' => $row['total']])) : '').'</span>'
            .'<span>'.$missing.'</span>'
            .'<span class="is-num">'.($row && $row['characters'] > 0 ? e(number_format($row['characters'], 0, ',', ' ')) : '—').'</span></span>');
    }

    public function pendingCount(): int
    {
        return app(TranslationQueue::class)->pending();
    }

    public function lastError(): ?string
    {
        return app(TranslationQueue::class)->lastError();
    }

    public function remaining(): ?int
    {
        return app(MachineTranslationService::class)->remaining();
    }

    public function isConfigured(): bool
    {
        return app(MachineTranslationService::class)->isConfigured();
    }

    /**
     * Spracovanie dávky počas otvorenej stránky (wire:poll).
     */
    public function processBatch(): void
    {
        if ($this->pendingCount() > 0) {
            app(TranslationQueue::class)->process(5);
        }
    }

    protected function getHeaderActions(): array
    {
        $t = fn (string $key, array $replace = []) => __('translator::admin.bulk.'.$key, $replace);

        return [
            Action::make('settings')->label($t('settings'))->icon(Heroicon::OutlinedCog6Tooth)->color('gray')
                ->url(ManageTranslatorSettings::getUrl())
                ->extraAttributes(['class' => 'admin-icon-tablet'])->tooltip($t('settings'))
                ->visible(fn () => ManageTranslatorSettings::canAccess()),
            Action::make('estimate')
                ->label($t('estimate'))
                ->icon(Heroicon::OutlinedCalculator)
                ->color('gray')
                ->extraAttributes(['class' => 'admin-icon-tablet admin-mobile-hidden'])->tooltip($t('estimate'))
                ->action(function (): void {
                    $this->form->getState();
                    $this->refreshOverview();
                }),
        ];
    }

    /** Tlačidlo Spustiť preklad v karte Odhad. */
    public function startAction(): Action
    {
        $t = fn (string $key, array $replace = []) => __('translator::admin.bulk.'.$key, $replace);

        return Action::make('start')
            ->label($t('start'))
            ->icon(Heroicon::OutlinedLanguage)
            ->disabled(fn () => ! $this->isConfigured())
            ->requiresConfirmation()
            ->modalDescription(fn () => $this->estimate ? $t('start_confirm', ['records' => $this->estimate['records'], 'characters' => number_format($this->estimate['characters'], 0, ',', ' ')]) : $t('start_confirm_unknown'))
            ->action(function () use ($t): void {
                $data = $this->form->getState();
                $count = app(TranslationQueue::class)->enqueue($data['models'], $data['locale']);
                Notification::make()->success()->title($t('queued', ['count' => $count]))->send();
            });
    }
}
