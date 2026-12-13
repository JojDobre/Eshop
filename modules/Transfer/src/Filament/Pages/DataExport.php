<?php

namespace Modules\Transfer\Filament\Pages;

use App\Filament\AdminGroup;
use App\Filament\Concerns\HasPeriodPresets;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Number;
use Modules\Invoices\InvoicePdf;
use Modules\Invoices\Models\Invoice;
use Modules\Transfer\Exports\ExportRunner;
use Modules\Transfer\Exports\Exports;
use Modules\Transfer\Exports\ExportWriter;
use Modules\Transfer\Models\ExportTemplate;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;
use ZipArchive;

/**
 * Export dát: entita, formát (CSV s oddeľovačom a kódovaním, XLSX, JSON, XML), stĺpce a obdobie.
 * Nastavenie sa dá uložiť ako šablóna a posielať e-mailom; doklady za obdobie ako ZIP s PDF.
 *
 * @property-read Schema $form
 */
class DataExport extends Page implements HasSchemas
{
    use HasPeriodPresets, InteractsWithSchemas;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowDownTray;

    protected static ?int $navigationSort = 80;

    protected static ?string $slug = 'export';

    protected string $view = 'transfer::export';

    /** @var array<string, mixed> */
    public array $data = [];

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminGroup::System;
    }

    public static function getNavigationLabel(): string
    {
        return __('transfer::admin.export.title');
    }

    public function getTitle(): string
    {
        return __('transfer::admin.export.title');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('transfer.manage') ?? false;
    }

    public function mount(): void
    {
        $this->form->fill(['entity' => 'orders', 'format' => 'csv', 'delimiter' => ';', 'encoding' => 'UTF-8', 'columns' => array_keys($this->columns('orders'))]);
    }

    /**
     * @return array<string, string>
     */
    private function columns(?string $entity): array
    {
        $definition = app(Exports::class)->find((string) $entity);

        return $definition ? collect(($definition->columns)())->map(fn ($column) => $column[0])->all() : [];
    }

    /** Ikona druhu exportu na dlaždici. */
    private static function entityIcon(string $key): Heroicon
    {
        return match ($key) {
            'orders' => Heroicon::OutlinedShoppingBag,
            'products' => Heroicon::OutlinedCube,
            'stock' => Heroicon::OutlinedArchiveBox,
            'customers' => Heroicon::OutlinedUsers,
            'invoices' => Heroicon::OutlinedDocumentText,
            'reservations' => Heroicon::OutlinedCalendarDays,
            default => Heroicon::OutlinedTableCells,
        };
    }

    /** Na tablete a telefóne kratší podnadpis „CSV alebo Excel“ (F-T-ExportDat). */
    public function getSubheading(): string|Htmlable|null
    {
        return new HtmlString('<span class="admin-mobile-hidden admin-tablet-hidden">'.e(__('transfer::admin.export.subheading')).'</span>'
            .'<span class="admin-desktop-hidden">'.e(__('transfer::admin.export.subheading_short')).'</span>');
    }

    /** Počet záznamov entity (v zvolenom období, ak ho entita má). */
    public function recordCount(string $entity, bool $withPeriod = false): int
    {
        $definition = app(Exports::class)->find($entity);

        if ($definition === null) {
            return 0;
        }

        $period = $withPeriod && $definition->hasPeriod ? [$this->data['from'] ?? null, $this->data['to'] ?? null] : [null, null];

        return ($definition->query)(...$period)->count();
    }

    public function form(Schema $schema): Schema
    {
        $t = fn (string $key, array $replace = []) => __('transfer::admin.export.'.$key, $replace);
        $hasPeriod = fn (Get $get) => (bool) app(Exports::class)->find((string) $get('entity'))?->hasPeriod;
        $definitions = collect(app(Exports::class)->all());

        return $schema->statePath('data')->columns(3)->components([
            Group::make()->columnSpan(2)->schema([
                Section::make($t('what'))->schema([
                    Radio::make('entity')->hiddenLabel()->required()->live()
                        // Dlaždica s ikonou nad názvom (F-ExportDat).
                        ->options($definitions->mapWithKeys(fn ($definition, $key) => [$key => new HtmlString('<span class="admin-tile-icon">'
                            .\Filament\Support\generate_icon_html(self::entityIcon($key))?->toHtml().'</span>'.e(($definition->label)()))])->all())
                        ->descriptions($definitions->mapWithKeys(fn ($definition, $key) => [$key => trans_choice('transfer::admin.export.records', $count = $this->recordCount($key), ['count' => Number::format($count)])])->all())
                        ->extraAttributes(['class' => 'admin-choice-cards is-tiles'])
                        ->afterStateUpdated(fn ($state, Set $set) => $set('columns', array_keys($this->columns($state)))),
                ]),
                Section::make($t('settings'))
                    ->description(fn (Get $get) => trans_choice('transfer::admin.export.records', $count = $this->recordCount((string) $get('entity'), true), ['count' => Number::format($count)]))
                    ->schema([
                        Grid::make(['default' => 1, 'lg' => 4])->schema([
                            ToggleButtons::make('format')->columnSpan(['default' => 1, 'lg' => 2])->label($t('format'))->required()->markAsRequired(false)->inline()->grouped()->live()
                                ->options(['csv' => 'CSV', 'xlsx' => 'XLSX', 'json' => 'JSON', 'xml' => 'XML']),
                            Select::make('delimiter')->label($t('delimiter'))->selectablePlaceholder(false)
                                ->options([';' => $t('semicolon'), ',' => $t('comma'), 'tab' => $t('tab')])->visible(fn (Get $get) => $get('format') === 'csv'),
                            Select::make('encoding')->label($t('encoding'))->selectablePlaceholder(false)
                                ->options(['UTF-8' => 'UTF-8', 'Windows-1250' => 'Windows-1250'])->visible(fn (Get $get) => $get('format') === 'csv'),
                        ]),
                        View::make('filament.period-presets')->visible($hasPeriod),
                        Grid::make(['default' => 2])->visible($hasPeriod)->extraAttributes(['class' => 'admin-period-dates'])->schema([
                            DatePicker::make('from')->hiddenLabel()->native(false)->live()->prefixIcon(Heroicon::OutlinedCalendar)->placeholder($t('from')),
                            DatePicker::make('to')->hiddenLabel()->native(false)->live()->prefixIcon(Heroicon::OutlinedCalendar)->placeholder($t('to')),
                        ]),
                        CheckboxList::make('columns')->label($t('columns'))->required()->markAsRequired(false)->bulkToggleable()->live()
                            ->options(fn (Get $get) => $this->columns($get('entity')))
                            ->helperText(fn (Get $get) => $t('columns_count', ['selected' => count((array) $get('columns')), 'total' => count($this->columns($get('entity')))]))
                            ->extraAttributes(['class' => 'admin-chip-checks']),
                    ]),
            ]),
            View::make('transfer::export-side')->columnSpan(1),
        ]);
    }

    protected function getHeaderActions(): array
    {
        $t = fn (string $key) => __('transfer::admin.export.'.$key);

        return array_values(array_filter([
            class_exists(InvoicePdf::class) ? Action::make('invoicesZip')->label($t('invoices_zip'))->icon(Heroicon::OutlinedArchiveBox)->color('gray')
                ->schema([
                    DatePicker::make('from')->label($t('from'))->required()->native(false)->default(now()->subMonthNoOverflow()->startOfMonth()),
                    DatePicker::make('to')->label($t('to'))->required()->native(false)->default(now()->subMonthNoOverflow()->endOfMonth()),
                ])
                ->extraAttributes(['class' => 'admin-mobile-hidden admin-icon-tablet'])->tooltip($t('invoices_zip'))
                ->action(fn (array $data) => $this->invoicesZip($data['from'], $data['to'])) : null,
            // Telefón: Stiahnuť pláva dole (F-M-ExportDat).
            Action::make('download')->label($t('download'))->icon(Heroicon::OutlinedArrowDownTray)->extraAttributes(['class' => 'admin-floating-mobile'])->action(fn () => $this->download()),
        ]));
    }

    /** Uloží aktuálne nastavenie ako šablónu (voliteľne s pravidelným posielaním e-mailom). */
    public function saveTemplateAction(): Action
    {
        $t = fn (string $key) => __('transfer::admin.export.'.$key);

        return Action::make('saveTemplate')->label($t('save_template'))->icon(Heroicon::OutlinedBookmark)->color('gray')
            ->schema([
                TextInput::make('name')->label($t('template_name'))->placeholder($t('template_placeholder'))->required()->maxLength(120),
                Select::make('schedule')->label($t('schedule'))->selectablePlaceholder(false)->default('none')->live()
                    ->options(collect(['none', 'daily', 'weekly', 'monthly'])->mapWithKeys(fn ($s) => [$s => $t('schedules.'.$s)])->all()),
                TextInput::make('email')->label($t('email'))->email()->required(fn (Get $get) => $get('schedule') !== 'none')
                    ->visible(fn (Get $get) => $get('schedule') !== 'none'),
            ])
            ->action(function (array $data) use ($t): void {
                ExportTemplate::query()->create([...$data, 'config' => collect($this->form->getState())->except(['from', 'to'])->all()]);
                Notification::make()->success()->title($t('template_saved'))->send();
            });
    }

    public function download(?array $config = null): ?BinaryFileResponse
    {
        $file = app(ExportRunner::class)->run($config ?? $this->form->getState());

        return response()->download($file['path'], $file['name'])->deleteFileAfterSend();
    }

    /**
     * @return Collection<int, ExportTemplate>
     */
    public function getTemplatesProperty(): Collection
    {
        return ExportTemplate::query()->orderBy('name')->get();
    }

    public function runTemplate(int $id): ?BinaryFileResponse
    {
        $template = ExportTemplate::query()->findOrFail($id);

        return $this->download($template->config);
    }

    public function deleteTemplate(int $id): void
    {
        ExportTemplate::query()->whereKey($id)->delete();
    }

    public function invoicesZip(string $from, string $to): ?StreamedResponse
    {
        $invoices = Invoice::query()->whereDate('issued_at', '>=', $from)->whereDate('issued_at', '<=', $to)->orderBy('id')->get();

        if ($invoices->isEmpty()) {
            Notification::make()->warning()->title(__('transfer::admin.export.empty'))->send();

            return null;
        }

        $path = tempnam(sys_get_temp_dir(), 'inv');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $pdf = app(InvoicePdf::class);

        foreach ($invoices as $invoice) {
            $zip->addFromString($invoice->number.'.pdf', $pdf->render($invoice));
        }

        $zip->close();

        return response()->streamDownload(function () use ($path): void {
            readfile($path);
            @unlink($path);
        }, 'doklady-'.str_replace('-', '', $from).'-'.str_replace('-', '', $to).'.zip', ['Content-Type' => 'application/zip']);
    }

    public static function formats(): array
    {
        return ExportWriter::FORMATS;
    }
}
