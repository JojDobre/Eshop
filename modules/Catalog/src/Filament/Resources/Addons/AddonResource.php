<?php

namespace Modules\Catalog\Filament\Resources\Addons;

use App\Core\Support\CurrencyContext;
use App\Core\Support\Price;
use App\Filament\AdminGroup;
use App\Filament\Concerns\FillsContentTranslations;
use App\Filament\Forms\MoneyInput;
use App\Filament\Forms\TranslationFields;
use App\Filament\Tables\AdminColumns;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use Modules\Catalog\CatalogFeatures;
use Modules\Catalog\Filament\Resources\Addons\Pages\ManageAddons;
use Modules\Catalog\Filament\Resources\Products\ProductResource;
use Modules\Catalog\Models\Addon;
use Modules\Catalog\Models\Product;
use UnitEnum;

class AddonResource extends Resource
{
    protected static ?string $model = Addon::class;

    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;

    protected static ?int $navigationSort = 16;

    protected static ?string $slug = 'addons';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminGroup::Catalog;
    }

    public static function getModelLabel(): string
    {
        return __('catalog::admin.addon.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('catalog::admin.addon.plural');
    }

    public static function canAccess(): bool
    {
        return CatalogFeatures::enabled('addons') && (auth()->user()?->can('catalog.manage') ?? false);
    }

    /** Symbol meny pre pole ceny („€“ namiesto „EUR“ – F-Doplnky). */
    private static function currencySymbol(): string
    {
        $currency = app(CurrencyContext::class)->current();

        return trim((string) preg_replace('/[\d\s.,\x{00A0}\x{202F}]/u', '', Price::format(0, $currency))) ?: $currency;
    }

    /**
     * Upozornenia doplnku: nie je priradený produktu, chýba preklad.
     *
     * @return list<array{text: string, fix?: string, url?: string}>
     */
    public static function warnings(Addon $record): array
    {
        return [
            ...((int) $record->products_count === 0 ? [[
                'text' => __('catalog::admin.addon.unused_warning'),
                'fix' => __('catalog::admin.addon.assign'),
                'url' => self::getUrl('index', ['edit' => $record->getKey()]),
            ]] : []),
            ...AdminColumns::missingTranslation($record),
        ];
    }

    public static function form(Schema $schema): Schema
    {
        $t = fn (string $key, array $replace = []) => __('catalog::admin.addon.'.$key, $replace);

        return $schema->components([
            // Náhľad v košíku pri úprave (F-M-Doplnky-uprava).
            View::make('catalog::filament.previews.addon-cart')
                ->viewData(fn (Get $get) => [
                    'name' => $get('name'),
                    'price' => self::previewPrice($get('price')),
                    'needsText' => (bool) $get('needs_text'),
                    'label' => $get('text_label'),
                    'max' => (int) ($get('text_max_length') ?: 100),
                ])
                ->visibleOn('edit'),
            TextInput::make('name')->label($t('name'))->placeholder($t('name_placeholder'))->required()->markAsRequired(false)->maxLength(120)->live(onBlur: true),
            TextInput::make('description')->label($t('description'))->placeholder($t('description_placeholder'))->maxLength(255),
            MoneyInput::make('price')->label($t('price'))->placeholder('0,00')->suffix(self::currencySymbol())
                ->live(onBlur: true)
                ->extraFieldWrapperAttributes(['class' => 'admin-field-price']),
            Toggle::make('needs_text')->label($t('needs_text'))->helperText($t('needs_text_help'))->default(true)->live(),
            Grid::make(2)->extraAttributes(['class' => 'admin-panel-pair admin-pair-code admin-pair-stack-mobile'])
                ->visible(fn (Get $get) => (bool) $get('needs_text'))
                ->schema([
                    TextInput::make('text_label')->label($t('text_label'))->placeholder($t('text_label_placeholder'))->maxLength(80)
                        ->live(onBlur: true),
                    TextInput::make('text_max_length')->label($t('text_max_length'))->integer()->minValue(1)->maxValue(500)->default(100)
                        ->live(onBlur: true),
                ]),
            // Produkty ako zbalený riadok s počtom (F-Doplnky).
            Section::make($t('products'))
                ->icon(Heroicon::OutlinedCube)
                ->description(fn (?Addon $record) => ($count = (int) $record?->products()->count()) > 0
                    ? trans_choice('admin.list.products_count', $count, ['count' => $count])
                    : $t('products_none'))
                ->extraAttributes(['class' => 'admin-acc'])
                ->contained(false)->collapsible()->collapsed()
                ->schema([
                    Select::make('products')->hiddenLabel()->helperText($t('products_help'))
                        ->relationship('products', 'id')
                        ->getOptionLabelFromRecordUsing(fn (Product $record) => $record->name)
                        ->multiple()->searchable()->preload(),
                ]),
            TranslationFields::section([
                'name' => fn (string $name) => TextInput::make($name)->label($t('name'))->maxLength(120),
                'description' => fn (string $name) => TextInput::make($name)->label($t('description'))->maxLength(255),
                'text_label' => fn (string $name) => TextInput::make($name)->label($t('text_label'))->maxLength(80),
            ], collapsedRow: true),
            Toggle::make('is_active')->label($t('is_active'))->helperText($t('is_active_help'))->default(true),
        ]);
    }

    /** Príplatok v náhľade („2,00 €“) z hodnoty poľa ceny. */
    private static function previewPrice(mixed $state): string
    {
        $currency = app(CurrencyContext::class)->current();
        $minor = is_numeric(str_replace(',', '.', (string) $state)) ? Price::toMinor(str_replace(',', '.', (string) $state), $currency) : 0;

        return Price::format($minor, $currency);
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $key) => __('catalog::admin.addon.'.$key);
        $tone = ['bg' => '#eef2ff', 'fg' => '#4f46e5'];
        $gift = '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7M7.5 8a2.5 2.5 0 0 1 0-5C10 3 12 8 12 8s2-5 4.5-5a2.5 2.5 0 0 1 0 5"/></svg>';
        $products = fn (Addon $record) => (int) $record->products_count === 0
            ? __('admin.list.no_products')
            : trans_choice('admin.list.products_count', (int) $record->products_count, ['count' => (int) $record->products_count]);

        return $table
            ->columns([
                AdminColumns::dragHandle(),
                // Dlaždica s ikonou darčeka, názov s ikonou upozornenia a počet produktov pod ním.
                TextColumn::make('name')->label($t('column_name'))->searchable()
                    ->formatStateUsing(function (Addon $record) use ($tone, $gift, $products) {
                        $warnings = self::warnings($record);
                        $warning = $warnings === [] ? '' : '<span class="admin-inline-warn" title="'.e(collect($warnings)->pluck('text')->implode(' · ')).'">'
                            .'<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 2 20h20z"/><path d="M12 10v4M12 17h.01"/></svg></span>';

                        return new HtmlString('<span class="admin-initials-name"><span class="admin-initials-tile" style="background:'.$tone['bg'].';color:'.$tone['fg'].'">'
                            .$gift.'</span><span class="admin-initials-text">'
                            .'<span class="admin-initials-title">'.e($record->name).$warning.'</span>'
                            .'<span class="admin-initials-meta">'.e($products($record)).'</span></span></span>');
                    })
                    ->extraCellAttributes(['data-mobile' => 'hidden']),
                TextColumn::make('price')->label($t('price'))->weight('semibold')
                    ->formatStateUsing(fn (Addon $record) => '+'.Price::format($record->price, $record->currency))
                    ->extraCellAttributes(['class' => 'admin-addon-cell', 'data-mobile' => 'hidden'])->width('5.625rem'),
                TextColumn::make('text_label')->label($t('text_column'))->placeholder('—')
                    ->state(fn (Addon $record) => $record->needs_text ? ($record->text_label ?: $t('needs_text')) : null)
                    ->extraCellAttributes(['class' => 'admin-addon-cell', 'data-mobile' => 'hidden'])->width('10.875rem')->visibleFrom('xl'),
                // Klik na stav ho prepne (aktívny / vypnutý).
                TextColumn::make('is_active')->label($t('status'))->badge()
                    ->formatStateUsing(fn (bool $state) => $state ? $t('active') : $t('inactive'))
                    ->color(fn (bool $state) => $state ? 'success' : 'gray')
                    ->extraAttributes(['class' => 'admin-dot-badge'])
                    ->extraCellAttributes(['class' => 'admin-addon-cell', 'data-mobile' => 'hidden'])->width('6.875rem')
                    ->action(fn (Addon $record) => $record->update(['is_active' => ! $record->is_active])),
                AdminColumns::mobileRow(
                    tile: fn (Addon $record) => [...$tone, 'icon' => $gift],
                    title: fn (Addon $record) => $record->name,
                    meta: fn (Addon $record) => '+'.Price::format($record->price, $record->currency).' · '.$products($record),
                    warnings: fn (Addon $record) => self::warnings($record),
                    badge: fn (Addon $record) => $record->is_active ? null : $t('inactive'),
                ),
            ])
            ->modifyQueryUsing(fn ($query) => $query->withCount('products'))
            ->searchPlaceholder($t('search'))
            ->defaultSort('position')
            ->reorderable('position')
            ->paginated(false)
            ->recordActions([
                ActionGroup::make([
                    ActionGroup::make([
                        EditAction::make()->icon(Heroicon::OutlinedPencilSquare)->color('gray')
                            ->mutateRecordDataUsing(fn (array $data, Addon $record) => FillsContentTranslations::contentTranslationsForForm($record, $data)),
                        Action::make('showProducts')->label($t('show_products'))->icon(Heroicon::OutlinedCube)->color('gray')
                            ->url(fn (Addon $record) => ProductResource::getUrl('index', ['filters' => ['addons' => ['values' => [$record->getKey()]]]]))
                            ->visible(fn (Addon $record) => (int) $record->products_count > 0),
                    ])->dropdown(false),
                    DeleteAction::make(),
                ])->icon(Heroicon::EllipsisHorizontal)->color('gray'),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageAddons::route('/')];
    }

    /** V menu pod položkou „ProductResource“ (zobrazí sa po jej otvorení), aby bolo hlavné menu krátke. */
    public static function getNavigationParentItem(): ?string
    {
        return ProductResource::getNavigationLabel();
    }
}
