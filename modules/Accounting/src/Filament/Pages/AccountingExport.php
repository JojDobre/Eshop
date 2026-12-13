<?php

namespace Modules\Accounting\Filament\Pages;

use App\Filament\AdminGroup;
use App\Filament\Concerns\HasPeriodPresets;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Modules\Accounting\AccountingDocuments;
use Modules\Accounting\AccountingExporters;
use Modules\Accounting\Models\AccountingExport as AccountingExportLog;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

/**
 * Export dokladov za obdobie do účtovného programu (Pohoda, Money S3).
 *
 * @property-read Schema $form
 */
class AccountingExport extends Page implements HasSchemas
{
    use HasPeriodPresets, InteractsWithSchemas;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static ?int $navigationSort = 70;

    protected static ?string $slug = 'accounting-export';

    protected string $view = 'accounting::export';

    /** @var array<string, mixed> */
    public array $data = [];

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminGroup::Reports;
    }

    public static function getNavigationLabel(): string
    {
        return __('accounting::admin.title');
    }

    public function getTitle(): string
    {
        return __('accounting::admin.title');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('accounting.export') ?? false;
    }

    public function mount(): void
    {
        $this->form->fill([
            'format' => 'pohoda',
            'from' => now()->subMonthNoOverflow()->startOfMonth()->toDateString(),
            'to' => now()->subMonthNoOverflow()->endOfMonth()->toDateString(),
            'documents' => ['invoices', 'credit_notes'],
        ]);
    }

    /** Na tablete a telefóne kratší podnadpis (F-T-UctovneExporty). */
    public function getSubheading(): string|Htmlable|null
    {
        return new HtmlString('<span class="admin-mobile-hidden admin-tablet-hidden">'.e(__('accounting::admin.subheading')).'</span>'
            .'<span class="admin-desktop-hidden">'.e(__('accounting::admin.subheading_short')).'</span>');
    }

    public function form(Schema $schema): Schema
    {
        $t = fn (string $key) => __('accounting::admin.'.$key);
        $exporters = app(AccountingExporters::class);

        return $schema->statePath('data')->columns(3)->components([
            Section::make($t('export'))->columnSpan(2)->schema([
                Radio::make('format')->label($t('format'))->required()->markAsRequired(false)->live()
                    ->options(collect($exporters->all())->map(fn ($exporter) => $t('formats.'.$exporter->key().'.name'))->all())
                    ->descriptions(collect($exporters->all())->map(fn ($exporter) => $t('formats.'.$exporter->key().'.description'))->all())
                    ->extraAttributes(['class' => 'admin-choice-cards admin-format-cards']),
                CheckboxList::make('documents')->label($t('documents'))->required()->markAsRequired(false)->live()->allowHtml()
                    ->options(fn (Get $get) => $this->documentOptions((string) $get('format')))
                    ->extraAttributes(['class' => 'admin-choice-cards is-compact']),
                View::make('filament.period-presets'),
                Grid::make(['default' => 2])->schema([
                    DatePicker::make('from')->hiddenLabel()->required()->native(false)->live()->prefixIcon(Heroicon::OutlinedCalendar),
                    DatePicker::make('to')->hiddenLabel()->required()->native(false)->afterOrEqual('from')->live()->prefixIcon(Heroicon::OutlinedCalendar),
                ]),
            ]),
            View::make('accounting::summary')->columnSpan(1),
        ]);
    }

    /**
     * Druhy dokladov s počtom v zvolenom období („Faktúry 142“).
     *
     * @return array<string, HtmlString>
     */
    private function documentOptions(string $format): array
    {
        $t = fn (string $key) => __('accounting::admin.'.$key);
        $summary = $this->summary();
        $keys = ['invoices', 'credit_notes'];

        if (app(AccountingExporters::class)->find($format)?->supportsOrders()) {
            $keys[] = 'orders';
        }

        return collect($keys)->mapWithKeys(fn (string $key) => [$key => new HtmlString(
            '<span class="admin-choice-count">'.e($t($key)).'<small>'.($summary[$key]['count'] ?? 0).'</small></span>'
        )])->all();
    }

    /** @return array<string, mixed> */
    public function summary(): array
    {
        $from = $this->data['from'] ?? null;
        $to = $this->data['to'] ?? null;

        return $from && $to ? app(AccountingDocuments::class)->summary(Carbon::parse($from), Carbon::parse($to)) : [];
    }

    /** Tlačidlo Stiahnuť XML v súhrne vpravo. */
    public function downloadAction(): Action
    {
        return Action::make('download')->label(__('accounting::admin.download'))->icon(Heroicon::OutlinedArrowDownTray)
            ->extraAttributes(['class' => 'w-full'])
            ->action(fn () => $this->download());
    }

    /**
     * Posledné stiahnuté exporty do karty „Naposledy stiahnuté“.
     *
     * @return list<array{id: int, label: string, date: string}>
     */
    public function recentExports(): array
    {
        return AccountingExportLog::query()->latest('id')->limit(5)->get()->map(fn (AccountingExportLog $export) => [
            'id' => $export->id,
            'label' => Str::ucfirst(self::labelForPeriod($export->from_date, $export->to_date)).' · '.__('accounting::admin.formats.'.$export->format.'.name'),
            'date' => $export->created_at->format('j. n.'),
        ])->all();
    }

    /** Stiahne znova export z histórie (s rovnakým formátom, obdobím a dokladmi). */
    public function downloadAgain(int $id): ?StreamedResponse
    {
        $export = AccountingExportLog::query()->find($id);

        if ($export === null || app(AccountingExporters::class)->find($export->format) === null) {
            return null;
        }

        $this->form->fill([
            'format' => $export->format,
            'documents' => $export->documents,
            'from' => $export->from_date->toDateString(),
            'to' => $export->to_date->toDateString(),
        ]);

        return $this->download();
    }

    public function download(): ?StreamedResponse
    {
        $data = $this->form->getState();
        $exporter = app(AccountingExporters::class)->find($data['format']);
        $from = Carbon::parse($data['from'])->startOfDay();
        $to = Carbon::parse($data['to'])->endOfDay();
        $documents = (array) $data['documents'];
        $source = app(AccountingDocuments::class);

        $invoices = $source->invoices($from, $to, $documents);
        $orders = $exporter->supportsOrders() && in_array('orders', $documents, true) ? $source->orders($from, $to) : collect();

        if ($invoices->isEmpty() && $orders->isEmpty()) {
            Notification::make()->warning()->title(__('accounting::admin.empty'))->send();

            return null;
        }

        $xml = $exporter->export($invoices, $orders);
        AccountingExportLog::record($exporter->key(), $from, $to, $documents);
        $name = $exporter->key().'-'.$from->format('Ymd').'-'.$to->format('Ymd').'.xml';

        return response()->streamDownload(fn () => print ($xml), $name, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
