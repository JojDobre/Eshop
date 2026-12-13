<?php

namespace Modules\Epr\Filament\Pages;

use App\Filament\AdminGroup;
use App\Filament\Concerns\HasPeriodPresets;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;
use Modules\Epr\EprSettings;
use Modules\Epr\Packaging;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

/**
 * Výkaz obalov za obdobie (štvrťrok, rok) pre organizáciu zodpovednosti výrobcov.
 *
 * @property-read Schema $form
 */
class EprReport extends Page implements HasSchemas
{
    use HasPeriodPresets, InteractsWithSchemas;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    protected static ?int $navigationSort = 72;

    protected static ?string $slug = 'epr';

    protected string $view = 'epr::report';

    /** @var array<string, mixed> */
    public array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->can('epr.manage') ?? false;
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminGroup::Reports;
    }

    public static function getNavigationLabel(): string
    {
        return __('epr::admin.title');
    }

    public function getTitle(): string
    {
        return __('epr::admin.title');
    }

    /** @var array<string, mixed> Obal jednej zásielky v gramoch podľa materiálu. */
    public array $shipment = [];

    public function mount(): void
    {
        $quarter = now()->subQuarterNoOverflow();
        $this->form->fill(['from' => $quarter->copy()->firstOfQuarter()->toDateString(), 'to' => $quarter->copy()->lastOfQuarter()->toDateString()]);
        $this->shipment = array_map(fn ($grams) => $grams + 0, app(EprSettings::class)->shipment_packaging);
    }

    /** Na telefóne kratší podnadpis „Výkaz EPR“ (F-M-Epr). */
    public function getSubheading(): string|Htmlable|null
    {
        return new HtmlString('<span class="admin-mobile-hidden">'.e(__('epr::admin.subheading')).'</span>'
            .'<span class="admin-mobile-only">'.e(__('epr::admin.subheading_short')).'</span>');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make()->extraAttributes(['class' => 'admin-period-bar'])->schema([
                View::make('filament.period-presets'),
                Grid::make(['default' => 2])->extraAttributes(['class' => 'admin-period-dates'])->schema([
                    DatePicker::make('from')->hiddenLabel()->required()->native(false)->live()->prefixIcon(Heroicon::OutlinedCalendar),
                    DatePicker::make('to')->hiddenLabel()->required()->native(false)->afterOrEqual('from')->live()->prefixIcon(Heroicon::OutlinedCalendar),
                ]),
            ]),
        ]);
    }

    /**
     * @return array{materials: array<string, array{products: int, shipments: int, total: int}>, orders: int}|null
     */
    public function getReportProperty(): ?array
    {
        $from = $this->data['from'] ?? null;
        $to = $this->data['to'] ?? null;

        return $from && $to ? app(Packaging::class)->report(Carbon::parse($from), Carbon::parse($to)) : null;
    }

    /** Počet aktívnych produktov bez zadaného obalu (výkaz by bol neúplný). */
    public function getMissingPackagingProperty(): int
    {
        return app(Packaging::class)->productsWithoutPackaging();
    }

    public function saveShipment(): void
    {
        $settings = app(EprSettings::class);
        $settings->shipment_packaging = array_filter(
            array_map(fn ($grams) => max(0, (float) $grams), array_intersect_key($this->shipment, array_flip(Packaging::MATERIALS))),
        );
        $settings->save();
        Notification::make()->success()->title(__('epr::admin.saved'))->send();
    }

    /** Tlačidlo Stiahnuť CSV v hlavičke výsledku. */
    public function downloadAction(): Action
    {
        return Action::make('download')->label(__('epr::admin.download'))->icon(Heroicon::OutlinedArrowDownTray)
            ->action(fn () => $this->download());
    }

    public function download(): ?StreamedResponse
    {
        $data = $this->form->getState();
        $report = app(Packaging::class)->report(Carbon::parse($data['from']), Carbon::parse($data['to']));
        $t = fn (string $key) => __('epr::admin.'.$key);

        $rows = [[$t('material'), $t('products_kg'), $t('shipments_kg'), $t('total_kg')]];

        foreach ($report['materials'] as $material => $values) {
            $rows[] = [$t('materials.'.$material), ...array_map(fn ($grams) => number_format($grams / 1000, 3, ',', ''), array_values($values))];
        }

        $csv = "\xEF\xBB\xBF".implode("\n", array_map(fn (array $row) => implode(';', $row), $rows))."\n";
        $name = 'epr-'.Carbon::parse($data['from'])->format('Ymd').'-'.Carbon::parse($data['to'])->format('Ymd').'.csv';

        return response()->streamDownload(fn () => print ($csv), $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
