<?php

namespace Modules\Catalog\Filament;

use App\Filament\Tables\AdminColumns;
use App\Models\User;
use App\Settings\CatalogSettings;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\CatalogFeatures;
use Modules\Catalog\Models\Product;
use Modules\Catalog\Models\ProductVariant;
use Modules\Catalog\Models\StockLot;
use Modules\Catalog\Models\StockMovement;
use Modules\Catalog\Models\Warehouse;
use Modules\Catalog\StockLots;

/**
 * Stĺpce, filtre a akcie zásob po skladoch a šaržiach (pri produkte aj v prehľade šarží).
 */
final class StockLotTable
{
    /** Koľko dní pred expiráciou sa šarža označí ako končiaca. */
    public static function warningDays(): int
    {
        return (int) rescue(fn () => app(CatalogSettings::class)->expiration_warning_days, 0, false);
    }

    /** @param  array<string, mixed>  $replace */
    public static function t(string $key, array $replace = []): string
    {
        return __('catalog::admin.lots.'.$key, $replace);
    }

    /**
     * @return array<int, mixed>
     */
    public static function columns(bool $withProduct): array
    {
        $warningDays = self::warningDays();

        return array_values(array_filter([
            // Dlaždica s obrázkom, názov a pod ním variant · sklad (na tablete variant · šarža), F-Zasoby.
            $withProduct ? ViewColumn::make('product')->label(self::t('product'))
                ->view('catalog::filament.stock.lot-product')
                ->searchable(query: fn (Builder $query, string $search) => $query->whereHas('product', fn ($product) => $product->where('name', 'like', '%'.$search.'%')))
                : null,
            $withProduct ? null : TextColumn::make('variant')->label(__('catalog::admin.variants.variant'))->placeholder('—')
                ->state(fn (StockLot $record) => $record->variant?->name()),
            $withProduct ? null : TextColumn::make('warehouse.name')->label(self::t('warehouse'))
                ->visible(fn () => CatalogFeatures::enabled('warehouses')),
            TextColumn::make('batch_number')->label(self::t('batch_number'))->placeholder('—')->searchable()
                ->fontFamily(FontFamily::Mono)->weight('semibold')
                ->visibleFrom($withProduct ? 'xl' : null)
                ->visible(fn () => CatalogFeatures::enabled('batches')),
            $withProduct ? null : TextColumn::make('produced_at')->label(self::t('produced_at'))->date()->placeholder('—')->toggleable(isToggledHiddenByDefault: true)
                ->visible(fn () => CatalogFeatures::enabled('batches')),
            // Dátum spotreby farebne podľa blízkosti expirácie, pod ním „o 5 dní“ alebo „po expirácii“.
            TextColumn::make('expires_at')->label(self::t('expires_at'))->date()->sortable()
                ->placeholder(fn (?StockLot $record) => $record !== null && blank($record->batch_number) ? self::t('no_batch') : self::t('no_expiry'))
                ->color(fn (StockLot $record) => match (true) {
                    $record->expires_at === null => null,
                    $record->isExpired() => 'danger',
                    $record->daysToExpiry() <= $warningDays => 'warning',
                    default => null,
                })
                ->description(fn (StockLot $record) => match (true) {
                    $record->expires_at === null => null,
                    $record->isExpired() => self::t('expired_short'),
                    $record->daysToExpiry() <= $warningDays => trans_choice('catalog::admin.lots.in_days', $record->daysToExpiry(), ['count' => $record->daysToExpiry()]),
                    default => null,
                })
                ->visible(fn () => CatalogFeatures::enabled('batches')),
            TextColumn::make('quantity')->label(self::t('quantity'))->sortable()->weight('semibold')
                ->formatStateUsing(fn ($state) => __('catalog::admin.lots.pieces', ['count' => $state])),
            // Telefón: „Kvetový med 450 g“, pod ním „64 ks · M-2611-03 · do 3. 11. 2028“ alebo upozornenie (F-M-Zasoby).
            $withProduct ? AdminColumns::mobileRow(
                tile: fn (StockLot $record) => self::tile($record),
                title: fn (StockLot $record) => trim(($record->product?->name ?? '').' '.($record->variant?->name() ?? '')),
                meta: fn (StockLot $record) => collect([
                    __('catalog::admin.lots.pieces', ['count' => $record->quantity]),
                    CatalogFeatures::enabled('batches') ? ($record->batch_number ?? self::t('no_batch')) : null,
                    $record->expires_at ? self::t('until').' '.$record->expires_at->format('j. n. Y') : null,
                ])->filter()->implode(' · '),
                warnings: fn (StockLot $record) => array_values(array_filter([match (true) {
                    $record->expires_at === null || ! CatalogFeatures::enabled('batches') => null,
                    $record->isExpired() => ['text' => self::t('expired')],
                    $record->daysToExpiry() <= $warningDays => ['text' => trans_choice('catalog::admin.lots.expires_in', $record->daysToExpiry(), ['count' => $record->daysToExpiry()])],
                    default => null,
                }])),
            ) : null,
        ]));
    }

    /**
     * Dlaždica riadku: fotka produktu alebo ikona obrázka na fialovom podklade (F-Zasoby).
     *
     * @return array<string, string>
     */
    public static function tile(StockLot $record): array
    {
        $url = $record->product?->mainImageUrl();

        return [
            'bg' => '#e0e7ff',
            'fg' => '#6366f1',
            'icon' => $url !== null
                ? '<img src="'.e($url).'" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:inherit">'
                : self::IMAGE_ICON,
        ];
    }

    /** Ikona obrázka v dlaždici produktu bez fotky. */
    public const IMAGE_ICON = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 17-5-5-9 8"/></svg>';

    /**
     * @return array<int, mixed>
     */
    public static function filters(bool $withTabs = false): array
    {
        $warningDays = self::warningDays();

        return array_values(array_filter([
            // V prehľade šarží tieto filtre nahrádzajú záložky nad tabuľkou.
            $withTabs ? null : Filter::make('in_stock')->label(self::t('only_in_stock'))->default()
                ->query(fn (Builder $query) => $query->where('quantity', '!=', 0)),
            $withTabs ? null : Filter::make('expiring')->label(self::t('expiring'))
                ->query(fn (Builder $query) => $query->whereNotNull('expires_at')->whereDate('expires_at', '<=', today()->addDays($warningDays)))
                ->visible(fn () => CatalogFeatures::enabled('batches')),
            $withTabs ? null : Filter::make('expired')->label(self::t('expired'))
                ->query(fn (Builder $query) => $query->whereDate('expires_at', '<', today()))
                ->visible(fn () => CatalogFeatures::enabled('batches')),
            SelectFilter::make('warehouse_id')->label(self::t('warehouse'))->relationship('warehouse', 'name')
                ->getOptionLabelFromRecordUsing(fn (Warehouse $record) => $record->name)
                ->visible(fn () => CatalogFeatures::enabled('warehouses')),
        ]));
    }

    /**
     * Príjem tovaru. Pri produkte je produkt daný, v prehľade šarží sa vyberá.
     */
    public static function receiveAction(?Product $product = null): Action
    {
        return Action::make('receive')
            ->label(self::t('receive'))
            ->icon('heroicon-o-arrow-down-tray')
            ->slideOver()->modalWidth(Width::Large)->extraModalWindowAttributes(['class' => 'admin-side-editor'])
            ->modalSubmitActionLabel(self::t('receive'))
            ->schema(self::receiveFields($product))
            ->action(fn (array $data) => self::receive($data, $product));
    }

    /**
     * Polia príjmu tovaru (okno na detaile produktu aj stály panel v zozname zásob).
     *
     * @return array<Component|Field>
     */
    public static function receiveFields(?Product $product = null): array
    {
        return [
            Select::make('product_id')->label(self::t('product'))
                ->options(fn () => Product::query()->where('track_stock', true)->where('is_bundle', false)->orderBy('id')->get()->mapWithKeys(fn (Product $item) => [$item->id => $item->name])->all())
                ->searchable()->required()->live()
                ->placeholder(self::t('product_placeholder'))
                ->visible($product === null),
            Select::make('product_variant_id')->label(__('catalog::admin.variants.variant'))
                ->options(fn (Get $get) => ProductVariant::query()->where('product_id', $product?->id ?? $get('product_id'))->get()->mapWithKeys(fn (ProductVariant $variant) => [$variant->id => $variant->name()])->all())
                ->visible(fn (Get $get) => ProductVariant::query()->where('product_id', $product?->id ?? $get('product_id'))->exists())
                ->required(fn (Get $get) => ProductVariant::query()->where('product_id', $product?->id ?? $get('product_id'))->exists()),
            // Sklad a počet vedľa seba, dátumy šarže vedľa seba (ako v návrhu).
            Group::make([
                Select::make('warehouse_id')->label(self::t('warehouse'))
                    ->options(fn () => Warehouse::query()->ordered()->get()->mapWithKeys(fn (Warehouse $warehouse) => [$warehouse->id => $warehouse->name])->all())
                    ->default(fn () => Warehouse::default()->id)->required()->selectablePlaceholder(false)
                    ->visible(fn () => CatalogFeatures::enabled('warehouses')),
                TextInput::make('quantity')->label(self::t('quantity_label'))->integer()->minValue(1)->required()
                    ->placeholder('0'),
            ])->columns(2)->columnSpanFull()->extraAttributes(['class' => 'admin-panel-pair']),
            TextInput::make('batch_number')->label(self::t('batch_label'))->maxLength(64)
                ->placeholder(self::t('batch_placeholder'))
                ->visible(fn () => CatalogFeatures::enabled('batches')),
            Group::make([
                self::datePicker('produced_at'),
                self::datePicker('expires_at'),
            ])->columns(2)->columnSpanFull()->extraAttributes(['class' => 'admin-panel-pair']),
            TextInput::make('note')->label(__('catalog::admin.stock.note'))->maxLength(255),
            Text::make(self::t('fefo_hint'))->color('gray')
                ->visible(fn () => CatalogFeatures::enabled('batches')),
        ];
    }

    /** Dátum šarže s ikonou kalendára a textom „Dátum“ (F-Zasoby). */
    private static function datePicker(string $name): DatePicker
    {
        return DatePicker::make($name)->label(self::t($name))
            ->native(false)->displayFormat('j. n. Y')->closeOnDateSelection()
            ->placeholder(self::t('date_placeholder'))
            ->prefixIcon(Heroicon::OutlinedCalendar)->inlinePrefix()
            ->extraAttributes(['class' => 'admin-date-field'])
            ->visible(fn () => CatalogFeatures::enabled('batches'));
    }

    /** Naskladnenie podľa vyplnených polí príjmu. */
    public static function receive(array $data, ?Product $product = null): void
    {
        $target = $product ?? Product::query()->findOrFail($data['product_id']);
        $variant = filled($data['product_variant_id'] ?? null) ? ProductVariant::query()->findOrFail($data['product_variant_id'])->setRelation('product', $target) : null;
        $warehouse = filled($data['warehouse_id'] ?? null) ? Warehouse::query()->findOrFail($data['warehouse_id']) : Warehouse::default();

        DB::transaction(fn () => app(StockLots::class)->receive(
            $target, $variant, $warehouse, (int) $data['quantity'],
            $data['batch_number'] ?? null, $data['produced_at'] ?? null, $data['expires_at'] ?? null,
            $data['note'] ?? null, self::user(),
        ));

        Notification::make()->success()->title(self::t('received'))->send();
    }

    /**
     * @return array<int, Action>
     */
    public static function recordActions(): array
    {
        return [self::adjustAction(), self::detailsAction(), self::transferAction(), self::writeOffAction()];
    }

    public static function adjustAction(): Action
    {
        return Action::make('adjust')->label(self::t('adjust'))->icon('heroicon-o-pencil-square')
            ->schema([
                TextInput::make('quantity')->label(self::t('counted'))->helperText(self::t('counted_help'))->integer()->minValue(0)->required()
                    ->default(fn (StockLot $record) => $record->quantity),
                TextInput::make('note')->label(__('catalog::admin.stock.note'))->maxLength(255),
            ])
            ->action(function (StockLot $record, array $data): void {
                DB::transaction(fn () => app(StockLots::class)->adjustLot($record, (int) $data['quantity'] - $record->quantity, StockMovement::MANUAL, $record->batch_number, $data['note'] ?? null, self::user()));
                Notification::make()->success()->title(__('catalog::admin.stock.adjusted'))->send();
            });
    }

    public static function detailsAction(): Action
    {
        return Action::make('details')->label(self::t('details'))->icon('heroicon-o-tag')
            ->visible(fn () => CatalogFeatures::enabled('batches'))
            ->fillForm(fn (StockLot $record) => ['batch_number' => $record->batch_number, 'produced_at' => $record->produced_at, 'expires_at' => $record->expires_at])
            ->schema([
                TextInput::make('batch_number')->label(self::t('batch_number'))->maxLength(64),
                DatePicker::make('produced_at')->label(self::t('produced_at')),
                DatePicker::make('expires_at')->label(self::t('expires_at')),
            ])
            ->action(fn (StockLot $record, array $data) => $record->update([
                'batch_number' => filled($data['batch_number']) ? $data['batch_number'] : null,
                'produced_at' => $data['produced_at'] ?: null,
                'expires_at' => $data['expires_at'] ?: null,
            ]));
    }

    public static function transferAction(): Action
    {
        return Action::make('transfer')->label(self::t('transfer'))->icon('heroicon-o-arrows-right-left')
            ->visible(fn (StockLot $record) => CatalogFeatures::enabled('warehouses') && $record->quantity > 0 && Warehouse::query()->count() > 1)
            ->schema([
                Select::make('warehouse_id')->label(self::t('target_warehouse'))
                    ->options(fn (StockLot $record) => Warehouse::query()->ordered()->whereKeyNot($record->warehouse_id)->get()->mapWithKeys(fn (Warehouse $warehouse) => [$warehouse->id => $warehouse->name])->all())
                    ->required(),
                TextInput::make('quantity')->label(self::t('quantity'))->integer()->minValue(1)
                    ->maxValue(fn (StockLot $record) => $record->quantity)->default(fn (StockLot $record) => $record->quantity)->required(),
            ])
            ->action(function (StockLot $record, array $data): void {
                DB::transaction(fn () => app(StockLots::class)->transfer($record, Warehouse::query()->findOrFail($data['warehouse_id']), (int) $data['quantity'], self::user()));
                Notification::make()->success()->title(self::t('transferred'))->send();
            });
    }

    public static function writeOffAction(): Action
    {
        return Action::make('writeOff')->label(self::t('write_off'))->icon('heroicon-o-trash')->color('danger')
            ->visible(fn (StockLot $record) => $record->quantity > 0)
            ->requiresConfirmation()
            ->modalDescription(self::t('write_off_help'))
            ->schema([TextInput::make('note')->label(__('catalog::admin.stock.note'))->maxLength(255)])
            ->action(function (StockLot $record, array $data): void {
                DB::transaction(fn () => app(StockLots::class)->writeOff($record, note: $data['note'] ?? null, user: self::user()));
                Notification::make()->success()->title(self::t('written_off'))->send();
            });
    }

    /**
     * Detail šarže (F-M-Zasoby-uprava): karta produktu, údaje šarže, Inventúra a Presunúť, posledné pohyby,
     * Hotovo a „Odpísať celú zásobu“. Na telefóne spodné okno, na počítači panel vpravo.
     */
    public static function lotAction(): Action
    {
        return Action::make('lot')->label(self::t('open'))->icon('heroicon-o-eye')
            ->slideOver()->modalWidth(Width::Large)
            ->extraModalWindowAttributes(['class' => 'admin-side-editor admin-lot-sheet'])
            ->modalHeading(self::t('sheet_heading'))
            ->schema([
                View::make('catalog::filament.stock.lot-sheet'),
                Actions::make([
                    self::adjustAction()->button()->outlined()->color('gray')->icon('heroicon-o-pencil'),
                    self::transferAction()->button()->outlined()->color('gray'),
                ])->fullWidth()->extraAttributes(['class' => 'admin-lot-sheet-actions']),
                View::make('catalog::filament.stock.lot-movements'),
            ])
            ->modalSubmitActionLabel(self::t('done'))
            ->modalCancelAction(false)
            ->extraModalFooterActions([
                self::writeOffAction()->name('writeOffLot')->label(self::t('write_off_all'))->link()->icon(null)
                    ->cancelParentActions()
                    ->extraAttributes(['class' => 'admin-lot-write-off']),
            ])
            ->action(fn () => null);
    }

    private static function user(): ?User
    {
        $user = auth()->user();

        return $user instanceof User ? $user : null;
    }
}
