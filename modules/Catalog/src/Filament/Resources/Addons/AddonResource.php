<?php

namespace Modules\Catalog\Filament\Resources\Addons;

use App\Core\Support\Price;
use App\Filament\AdminGroup;
use App\Filament\Concerns\FillsContentTranslations;
use App\Filament\Forms\MoneyInput;
use App\Filament\Forms\TranslationFields;
use App\Filament\Tables\AdminColumns;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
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

    public static function form(Schema $schema): Schema
    {
        $t = fn (string $key) => __('catalog::admin.addon.'.$key);

        return $schema->columns(2)->components([
            TextInput::make('name')->label($t('name'))->required()->maxLength(120),
            MoneyInput::make('price')->label($t('price'))->helperText($t('price_help'))->required()->default(0),
            TextInput::make('description')->label($t('description'))->maxLength(255)->columnSpanFull(),
            Toggle::make('needs_text')->label($t('needs_text'))->helperText($t('needs_text_help'))->live(),
            TextInput::make('text_label')->label($t('text_label'))->placeholder($t('text_label_placeholder'))->maxLength(80)
                ->visible(fn (Get $get) => (bool) $get('needs_text')),
            TextInput::make('text_max_length')->label($t('text_max_length'))->integer()->minValue(1)->maxValue(500)->default(50)
                ->visible(fn (Get $get) => (bool) $get('needs_text')),
            Select::make('products')->label($t('products'))->helperText($t('products_help'))
                ->relationship('products', 'id')
                ->getOptionLabelFromRecordUsing(fn (Product $record) => $record->name)
                ->multiple()->searchable()->preload()->columnSpanFull(),
            TextInput::make('position')->label($t('position'))->integer()->default(0),
            Toggle::make('is_active')->label($t('is_active'))->default(true)->inline(false),
            TranslationFields::section([
                'name' => fn (string $name) => TextInput::make($name)->label($t('name'))->maxLength(120),
                'description' => fn (string $name) => TextInput::make($name)->label($t('description'))->maxLength(255),
                'text_label' => fn (string $name) => TextInput::make($name)->label($t('text_label'))->maxLength(80),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $key) => __('catalog::admin.addon.'.$key);

        return $table
            ->columns([
                AdminColumns::iconTile(Heroicon::OutlinedGift),
                TextColumn::make('name')->label($t('name'))->weight('semibold')->searchable()
                    ->description(fn (Addon $record) => (int) $record->products_count === 0
                        ? __('admin.list.unused')
                        : trans_choice('admin.list.products_count', (int) $record->products_count, ['count' => (int) $record->products_count])),
                TextColumn::make('price')->label($t('price'))->weight('semibold')
                    ->formatStateUsing(fn (Addon $record) => '+'.Price::format($record->price, $record->currency)),
                TextColumn::make('text_label')->label($t('text_column'))->placeholder('—')
                    ->state(fn (Addon $record) => $record->needs_text ? ($record->text_label ?: $t('needs_text')) : null),
                // Klik na stav ho prepne (aktívny / vypnutý).
                TextColumn::make('is_active')->label($t('status'))->badge()
                    ->formatStateUsing(fn (bool $state) => $state ? $t('active') : $t('inactive'))
                    ->color(fn (bool $state) => $state ? 'success' : 'gray')
                    ->extraAttributes(['class' => 'admin-dot-badge'])
                    ->action(fn (Addon $record) => $record->update(['is_active' => ! $record->is_active])),
                AdminColumns::warnings(fn (Addon $record) => [
                    ...((int) $record->products_count === 0 ? [['text' => __('admin.list.unused_warning')]] : []),
                    ...AdminColumns::missingTranslation($record),
                ]),
            ])
            ->modifyQueryUsing(fn ($query) => $query->withCount('products'))
            ->searchPlaceholder($t('search'))
            ->defaultSort('position')
            ->reorderable('position')
            ->recordActions([
                ActionGroup::make([
                    EditAction::make()->mutateRecordDataUsing(fn (array $data, Addon $record) => FillsContentTranslations::contentTranslationsForForm($record, $data)),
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
