<?php

namespace Modules\Transfer\Filament\Pages;

use App\Filament\AdminGroup;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Modules\Transfer\Imports\Importers;
use Modules\Transfer\Imports\ImportRunner;
use Modules\Transfer\Imports\SpreadsheetReader;
use Modules\Transfer\Models\DataImport;
use UnitEnum;

/**
 * Import produktov a zákazníkov z CSV/XLSX: nahratie, priradenie stĺpcov s náhľadom a kontrolou chýb,
 * potom spracovanie po častiach (stránka sa sama obnovuje, kým import nie je hotový).
 *
 * @property-read Schema $form
 */
class DataImportPage extends Page implements HasSchemas
{
    use InteractsWithSchemas;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    protected static ?int $navigationSort = 81;

    protected static ?string $slug = 'import';

    protected string $view = 'transfer::import';

    /** @var array<string, mixed> */
    public array $data = [];

    public ?int $importId = null;

    /** @var array<string, string> stĺpec súboru → pole */
    public array $mapping = [];

    /** @var array<string, string> priradenie navrhnuté automaticky (pre štítok „automaticky“) */
    public array $guessed = [];

    /** Krok pred spustením: priradenie stĺpcov (mapping) alebo kontrola (review). */
    public string $step = 'mapping';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminGroup::System;
    }

    public static function getNavigationLabel(): string
    {
        return __('transfer::admin.import.title');
    }

    public function getTitle(): string
    {
        return __('transfer::admin.import.title');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('transfer.manage') ?? false;
    }

    public function mount(): void
    {
        $this->form->fill(['entity' => 'products']);
    }

    public function form(Schema $schema): Schema
    {
        $t = fn (string $key) => __('transfer::admin.import.'.$key);

        return $schema->statePath('data')->components([
            Section::make($t('file_step'))->description($t('help'))->columns(2)->schema([
                Select::make('entity')->label($t('entity'))->required()->markAsRequired(false)->selectablePlaceholder(false)
                    ->options(collect(app(Importers::class)->all())->map(fn ($importer) => $importer->label())->all()),
                FileUpload::make('file')->label($t('file'))->required()->markAsRequired(false)->disk('local')->directory('imports')->visibility('private')
                    ->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])
                    ->maxSize(51200)->storeFileNamesIn('file_name'),
            ]),
        ]);
    }

    public function getImportProperty(): ?DataImport
    {
        return $this->importId ? DataImport::query()->find($this->importId) : null;
    }

    /** Po nahratí: zistí stĺpce a navrhne priradenie. */
    public function upload(): void
    {
        $state = $this->form->getState();
        $runner = app(ImportRunner::class);
        $importer = app(Importers::class)->find($state['entity']);
        $path = storage_path('app/private/'.$state['file']);
        $header = SpreadsheetReader::header($path);

        if ($header === []) {
            Notification::make()->danger()->title(__('transfer::admin.import.empty_file'))->send();

            return;
        }

        $import = DataImport::query()->create([
            'user_id' => auth()->id(),
            'entity' => $importer->key(),
            'file_path' => $state['file'],
            'file_name' => basename((string) ($state['file_name'] ?? $state['file'])),
            'total_rows' => SpreadsheetReader::count($path),
            'mapping' => $runner->guessMapping($importer, $header),
        ]);

        $this->importId = $import->id;
        $this->mapping = $import->mapping;
        $this->guessed = $import->mapping;
        $this->step = 'mapping';
    }

    /** Na tablete a telefóne kratší podnadpis „CSV alebo XLSX“ (F-T-ImportDat). */
    public function getSubheading(): string|Htmlable|null
    {
        return new HtmlString('<span class="admin-mobile-hidden admin-tablet-hidden">'.e(__('transfer::admin.import.subheading')).'</span>'
            .'<span class="admin-desktop-hidden">'.e(__('transfer::admin.import.subheading_short')).'</span>');
    }

    /** Číslo aktuálneho kroku 1–4 (súbor, priradenie, kontrola, import). */
    public function currentStep(): int
    {
        $import = $this->import;

        return match (true) {
            $import === null => 1,
            $import->status === 'mapping' => $this->step === 'review' ? 3 : 2,
            default => 4,
        };
    }

    /**
     * Ukážková hodnota každého stĺpca z prvého riadku súboru.
     *
     * @return array<string, string>
     */
    public function getExamplesProperty(): array
    {
        if (! $this->import) {
            return [];
        }

        foreach (SpreadsheetReader::rows(app(ImportRunner::class)->path($this->import)) as $row) {
            return $row;
        }

        return [];
    }

    public function review(): void
    {
        $this->step = 'review';
    }

    public function backToMapping(): void
    {
        $this->step = 'mapping';
    }

    /**
     * @return array<string, string>
     */
    public function getFieldsProperty(): array
    {
        return $this->import ? app(Importers::class)->find($this->import->entity)->fields() : [];
    }

    /**
     * @return list<array{row: int, data: array<string, string>, errors: list<string>}>
     */
    public function getPreviewProperty(): array
    {
        if (! $this->import) {
            return [];
        }

        $this->import->mapping = $this->mapping;

        return app(ImportRunner::class)->preview($this->import);
    }

    public function start(): void
    {
        $import = $this->import;
        $importer = app(Importers::class)->find($import->entity);

        if (! in_array($importer->keyField(), $this->mapping, true)) {
            Notification::make()->danger()->title(__('transfer::admin.import.key_required', ['field' => $importer->fields()[$importer->keyField()] ?? $importer->keyField()]))->send();

            return;
        }

        $import->update(['mapping' => $this->mapping, 'status' => 'running']);
        $this->continueImport();
    }

    /** Ďalšia časť importu (volá sa opakovane, kým nie je hotový). */
    public function continueImport(): void
    {
        $import = $this->import;

        if ($import === null || $import->status !== 'running') {
            return;
        }

        if (app(ImportRunner::class)->process($import, 8.0)) {
            @unlink(app(ImportRunner::class)->path($import));
            Notification::make()->success()->title(__('transfer::admin.import.finished', ['created' => $import->created_count, 'updated' => $import->updated_count]))->send();
        }
    }

    public function restart(): void
    {
        $this->importId = null;
        $this->mapping = [];
        $this->guessed = [];
        $this->step = 'mapping';
        $this->form->fill(['entity' => 'products']);
    }

    /** V menu pod položkou „DataExport“ (zobrazí sa po jej otvorení), aby bolo hlavné menu krátke. */
    public static function getNavigationParentItem(): ?string
    {
        return DataExport::getNavigationLabel();
    }
}
