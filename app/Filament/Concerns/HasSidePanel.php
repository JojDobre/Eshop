<?php

namespace App\Filament\Concerns;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;

/**
 * Bočný panel vpravo vedľa zoznamu (podľa návrhu): na desktope je stále viditeľný a ponúka pridanie
 * nového záznamu, klik na riadok v ňom otvorí úpravu. Na tablete a mobile sa panel otvorí až tlačidlom
 * alebo klikom na riadok (ako spodný panel).
 *
 * Formulár je formulár zdroja (Resource::form), takže polia, preklady a vzťahy sa ukladajú rovnako
 * ako v doterajších oknách pridania a úpravy. Stránka môže upraviť dáta pred uložením
 * (panelCreateData, panelUpdateData) a pred naplnením formulára (panelRecordData).
 *
 * @mixin ListRecords
 */
trait HasSidePanel
{
    /** Kľúč upravovaného záznamu (null = pridanie nového). */
    public ?string $panelKey = null;

    /** Panel otvorený na úzkej obrazovke (na desktope je viditeľný stále). */
    public bool $panelOpen = false;

    /** @var array<string, mixed>|null */
    public ?array $panelData = [];

    private ?Model $panelRecordCache = null;

    public function mountHasSidePanel(): void
    {
        $this->fillNewPanel();

        // Odkaz „?edit=ID“ (napr. „Preložiť“ v upozornení) otvorí záznam rovno v paneli.
        $key = request()->query('edit');

        if (is_string($key) && $key !== '') {
            $this->openInPanel($key);
        }
    }

    /** Dá sa v paneli pridať nový záznam? Inak panel slúži len na detail a úpravu. */
    public function panelCanCreate(): bool
    {
        return true;
    }

    /** Vlastná päta panelu (Blade view), napr. tlačidlá Schváliť / Zamietnuť; null = Uložiť a Zrušiť. */
    public function panelFooterView(): ?string
    {
        return null;
    }

    /** Ikonové akcie v hlavičke panelu (Blade view), napr. ceruzka na úplnú úpravu. */
    public function panelHeaderView(): ?string
    {
        return null;
    }

    /** Polia panelu; predvolene formulár zdroja. */
    protected function panelSchema(Schema $schema): Schema
    {
        return static::getResource()::form($schema);
    }

    /** Prázdny formulár s predvolenými hodnotami polí a hodnotami stránky (panelDefaults). */
    private function fillNewPanel(): void
    {
        $this->panelForm->fill();
        $this->panelData = [...($this->panelData ?? []), ...$this->panelDefaults()];
    }

    /** @return array<string, mixed> */
    protected function panelDefaults(): array
    {
        return [];
    }

    public function panelForm(Schema $schema): Schema
    {
        $record = $this->panelRecord();

        return $this->panelSchema($schema)
            ->statePath('panelData')
            ->model($record ?? static::getResource()::getModel())
            ->operation($record ? 'edit' : 'create');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Group::make([
                Group::make([
                    $this->getTabsContentComponent(),
                    RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_BEFORE),
                    EmbeddedTable::make(),
                    RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_AFTER),
                    ...$this->panelMainAfter(),
                ])->extraAttributes(['class' => 'admin-panel-main']),
                View::make('filament.side-panel'),
            ])->extraAttributes([
                'class' => trim('admin-panel-layout '.$this->panelLayoutClass()),
                'data-compact-width' => '480',
                'style' => '--admin-panel-w: '.$this->panelWidths()[0].'; --admin-panel-w-t: '.$this->panelWidths()[1],
            ]),
        ]);
    }

    /**
     * Šírka panela na PC a na tablete podľa návrhu stránky (predvolene 380 px a 340 px).
     *
     * @return array{0: string, 1: string}
     */
    protected function panelWidths(): array
    {
        return ['23.75rem', '21.25rem'];
    }

    /** Doplnková trieda rozloženia, napr. is-reading (úzky zoznam a široký panel ako v pošte). */
    protected function panelLayoutClass(): string
    {
        return '';
    }

    /**
     * Ďalší obsah pod tabuľkou (napr. mesačný kalendár voľna).
     *
     * @return array<Component>
     */
    protected function panelMainAfter(): array
    {
        return [];
    }

    /**
     * Klik na riadok otvorí záznam v paneli; akcia „Upraviť“ v menu riadku tiež (namiesto okna).
     */
    public function table(Table $table): Table
    {
        $table = parent::table($table)->recordAction('editInPanel')->recordUrl(null)
            // Záznam otvorený v paneli je v zozname zvýraznený.
            ->recordClasses(fn (Model $record) => $this->panelKey !== null && (string) $record->getKey() === $this->panelKey ? 'admin-row-selected' : null);

        $redirect = function (array $actions) use (&$redirect): void {
            foreach ($actions as $action) {
                if ($action instanceof ActionGroup) {
                    $redirect($action->getActions());
                } elseif ($action instanceof EditAction) {
                    $action->modalHidden()->action(fn (Model $record) => $this->editInPanel((string) $record->getKey()));
                }
            }
        };
        $redirect($table->getRecordActions());

        return $table;
    }

    public function panelRecord(): ?Model
    {
        if ($this->panelKey === null) {
            return null;
        }

        if ($this->panelRecordCache?->getKey() == $this->panelKey) {
            return $this->panelRecordCache;
        }

        return $this->panelRecordCache = static::getResource()::getEloquentQuery()->find($this->panelKey);
    }

    public function editInPanel(string $key, bool $open = true): void
    {
        $this->openInPanel($key, $open);
    }

    /** Naplní panel záznamom (stránka môže editInPanel prepísať a volať túto metódu). */
    protected function openInPanel(string $key, bool $open = true): void
    {
        $this->panelKey = $key;
        $this->panelRecordCache = null;
        // Formulár sa zostaví znova s novým záznamom (model, operácia, viditeľnosť polí).
        unset($this->cachedSchemas['panelForm']);
        $record = $this->panelRecord();

        if ($record === null) {
            $this->newInPanel();

            return;
        }

        $this->panelOpen = $open;
        $this->resetValidation();
        $this->panelForm->fill($this->panelRecordData($record->attributesToArray(), $record));
    }

    public function newInPanel(bool $open = true): void
    {
        $this->panelKey = null;
        $this->panelRecordCache = null;
        unset($this->cachedSchemas['panelForm']);
        $this->panelOpen = $open;
        $this->resetValidation();
        $this->fillNewPanel();
    }

    public function closePanel(): void
    {
        $this->newInPanel(open: false);
    }

    public function savePanel(): void
    {
        $record = $this->panelRecord();

        if ($record !== null) {
            $this->panelPersist($record, $this->panelUpdateData($this->panelForm->getState(), $record));

            Notification::make()->success()->title(__('admin.side_panel.saved'))->send();
            $this->editInPanel((string) $record->getKey(), $this->panelOpen);

            return;
        }

        $model = static::getResource()::getModel();
        $record = $this->panelPersist(new $model, $this->panelCreateData($this->panelForm->getState()));
        $this->panelForm->model($record)->saveRelationships();

        Notification::make()->success()->title(__('admin.side_panel.created'))->send();
        $this->newInPanel(open: false);
    }

    /** Tlačidlo „Pridať …“ v hlavičke: vyčistí panel (na mobile ho otvorí). */
    protected function panelCreateAction(): Action
    {
        $key = 'admin.side_panel.'.$this->panelName();

        return Action::make('panelNew')
            ->label(__(trans()->has($key.'.button') ? $key.'.button' : $key.'.add'))
            ->icon(Heroicon::Plus)
            ->action(fn () => $this->newInPanel());
    }

    /** Akcia odstránenia z menu riadku (ak ju tabuľka má a záznam sa dá zmazať). */
    public function panelDeleteVisible(): bool
    {
        $record = $this->panelRecord();
        $action = $record ? $this->getTable()->getAction('delete') : null;

        if ($action === null) {
            return false;
        }

        // Akcia v menu riadku: záznam treba nastaviť aj skupine, ktorá kontroluje ostatné akcie.
        $action->getGroup()?->record($record);

        return $action->record($record)->isVisible();
    }

    /** Posledný riadok zoznamu na mobile („Nový stav“) z kľúča admin.side_panel.{name}.new; null = bez riadka. */
    public function panelMobileNewLabel(): ?string
    {
        $key = 'admin.side_panel.'.$this->panelName().'.new';

        return $this->panelCanCreate() && trans()->has($key) ? __($key) : null;
    }

    /** Text odstránenia na mobile (napr. „Odstrániť štítok“); bez vlastného kľúča všeobecné „Odstrániť“. */
    public function panelDeleteLabel(): string
    {
        $key = 'admin.side_panel.'.$this->panelName().'.delete';

        return trans()->has($key) ? __($key) : __('admin.side_panel.delete');
    }

    /** Kľúč v admin.side_panel s nadpismi panelu (add, edit, voliteľne delete, button). */
    abstract protected function panelName(): string;

    public function panelHeading(): string|Htmlable
    {
        $record = $this->panelRecord();
        $key = 'admin.side_panel.'.$this->panelName();

        return $record
            ? __($key.'.edit', ['name' => static::getResource()::getRecordTitle($record)])
            : __($key.'.add');
    }

    /**
     * Dáta záznamu pre formulár: preložiteľné stĺpce v jazyku obsahu (ako v okne úpravy).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function panelRecordData(array $data, Model $record): array
    {
        return FillsContentTranslations::contentTranslationsForForm($record, $data);
    }

    /**
     * Uloží nový alebo existujúci záznam (stránka môže prepísať, napr. pri vlastných poliach).
     *
     * @param  array<string, mixed>  $data
     */
    protected function panelPersist(Model $record, array $data): Model
    {
        $record->fill($data)->save();

        return $record;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function panelCreateData(array $data): array
    {
        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function panelUpdateData(array $data, Model $record): array
    {
        return $data;
    }

    /** Po zmazaní záznamu, ktorý je otvorený v paneli, sa panel vráti na pridanie. */
    public function renderingHasSidePanel(): void
    {
        if ($this->panelKey !== null && $this->panelRecord() === null) {
            $this->newInPanel(open: false);
        }

        // Bez možnosti pridania (napr. hodnotenia) ukáže panel na desktope prvý záznam zoznamu.
        if ($this->panelKey === null && ! $this->panelCanCreate() && ($first = $this->getFilteredSortedTableQuery()?->first()) !== null) {
            $this->editInPanel((string) $first->getKey(), open: false);
        }
    }
}
