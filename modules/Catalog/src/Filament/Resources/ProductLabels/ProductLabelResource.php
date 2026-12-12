<?php

namespace Modules\Catalog\Filament\Resources\ProductLabels;

use App\Filament\AdminGroup;
use App\Filament\Concerns\FillsContentTranslations;
use App\Filament\Forms\ColorSwatches;
use App\Filament\Forms\TranslationFields;
use App\Filament\Tables\AdminColumns;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use Modules\Catalog\Filament\Resources\ProductLabels\Pages\ManageProductLabels;
use Modules\Catalog\Filament\Resources\Products\ProductResource;
use Modules\Catalog\Models\ProductLabel;
use UnitEnum;

/**
 * Vlastné štítky produktov (Vlajková loď, Bio, Domáce…) s farbou pozadia a textu.
 */
class ProductLabelResource extends Resource
{
    protected static ?string $model = ProductLabel::class;

    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?int $navigationSort = 12;

    protected static ?string $slug = 'product-labels';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminGroup::Catalog;
    }

    /** V menu pod položkou „Produkty“. */
    public static function getNavigationParentItem(): ?string
    {
        return ProductResource::getNavigationLabel();
    }

    public static function getModelLabel(): string
    {
        return __('catalog::admin.product_labels.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('catalog::admin.product_labels.plural');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('catalog.manage') ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        $t = fn (string $key) => __('catalog::admin.product_labels.'.$key);

        return $schema->columns(1)->components([
            View::make('catalog::filament.previews.label'),
            TextInput::make('name')->label($t('name'))->required()->markAsRequired(false)->maxLength(40)->placeholder($t('name_placeholder'))
                ->live(onBlur: true)->afterStateUpdated(TranslationFields::fillEmpty('name')),
            // Na mobile návrh píše len „Farba“.
            ColorSwatches::make('color')->label(new HtmlString('<span class="admin-mobile-hidden">'.e($t('color')).'</span><span class="admin-mobile-only">'.e($t('column_color')).'</span>'))->required()->markAsRequired(false)->default(ColorSwatches::PALETTE[0])->hideCode(),
            // Farba textu: biela alebo čierna (staršia vlastná farba ostane ako tretia voľba).
            ToggleButtons::make('text_color')->label($t('text_color'))->required()->markAsRequired(false)->default('#FFFFFF')
                ->options(fn (?ProductLabel $record) => self::textColors($record))
                // Staršie záznamy môžu mať farbu malými písmenami.
                ->formatStateUsing(fn (?string $state) => $state === null ? null : strtoupper($state))
                ->inline()->grouped()->live(),
            TranslationFields::rows('name', fn (string $name) => TextInput::make($name)->maxLength(40)),
        ]);
    }

    /** Ikona štítka v dlaždici mobilného riadka (návrh F-M-Stitky). */
    private const TAG_ICON = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12V3h9l9 9-9 9z"/><circle cx="7.5" cy="7.5" r="1.5"/></svg>';

    /**
     * Upozornenia štítka: nepoužitý, chýbajúci preklad.
     *
     * @return list<array{text: string, tone?: string}>
     */
    public static function warnings(ProductLabel $record): array
    {
        return [
            ...((int) $record->products_count === 0 ? [['text' => __('catalog::admin.product_labels.unused_warning')]] : []),
            ...AdminColumns::missingTranslation($record, url: self::getUrl('index', ['edit' => $record->getKey()])),
        ];
    }

    /** @return array<string, string> */
    private static function textColors(?ProductLabel $record): array
    {
        $options = [
            '#FFFFFF' => __('catalog::admin.product_labels.text_white'),
            '#111827' => __('catalog::admin.product_labels.text_black'),
        ];
        $current = strtoupper((string) $record?->text_color);

        if ($current !== '' && ! array_key_exists($current, $options)) {
            $options[$current] = $current;
        }

        return $options;
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $key) => __('catalog::admin.product_labels.'.$key);

        return $table
            ->columns([
                AdminColumns::dragHandle(),
                AdminColumns::coloredName('name', $t('column_name'), 'color', 'text_color')->width('10.25rem'),
                AdminColumns::swatch('color', $t('column_color'))->width('8.375rem')->visibleFrom('xl'),
                AdminColumns::usage('products_count', __('admin.list.usage'))->sortable(false),
                AdminColumns::warnings(fn (ProductLabel $record) => self::warnings($record))->width('4.625rem'),
                AdminColumns::mobileRow(
                    tile: fn (ProductLabel $record) => ['bg' => $record->color, 'fg' => $record->text_color, 'icon' => self::TAG_ICON],
                    title: fn (ProductLabel $record) => $record->name,
                    meta: fn (ProductLabel $record) => (int) $record->products_count === 0
                        ? __('admin.list.no_products')
                        : trans_choice('admin.list.products_count', (int) $record->products_count, ['count' => (int) $record->products_count]),
                    warnings: fn (ProductLabel $record) => self::warnings($record),
                ),
            ])
            ->modifyQueryUsing(fn ($query) => $query->withCount('products'))
            ->searchPlaceholder($t('search'))
            ->defaultSort('position')
            ->reorderable('position')
            ->recordActions([
                ActionGroup::make([
                    ActionGroup::make([
                        EditAction::make()->icon(Heroicon::OutlinedPencilSquare)->color('gray')
                            ->mutateRecordDataUsing(fn (array $data, ProductLabel $record) => FillsContentTranslations::contentTranslationsForForm($record, $data)),
                        Action::make('showProducts')->label($t('show_products'))->icon(Heroicon::OutlinedSquares2x2)->color('gray')
                            ->url(fn (ProductLabel $record) => ProductResource::getUrl('index', ['filters' => ['labels' => ['values' => [$record->getKey()]]]])),
                    ])->dropdown(false),
                    DeleteAction::make(),
                ])->icon(Heroicon::EllipsisHorizontal)->color('gray'),
            ])
            ->paginated(false);
    }

    public static function getPages(): array
    {
        return ['index' => ManageProductLabels::route('/')];
    }
}
