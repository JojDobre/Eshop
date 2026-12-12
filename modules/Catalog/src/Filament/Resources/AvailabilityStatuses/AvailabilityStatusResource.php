<?php

namespace Modules\Catalog\Filament\Resources\AvailabilityStatuses;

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
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Catalog\Filament\Resources\AvailabilityStatuses\Pages\ManageAvailabilityStatuses;
use Modules\Catalog\Filament\Resources\Products\ProductResource;
use Modules\Catalog\Models\AvailabilityStatus;
use UnitEnum;

/**
 * Vlastné stavy dostupnosti (Skladom, Na objednávku, Nedostupné…), ktoré sa pri produkte zobrazia namiesto stavu skladu.
 */
class AvailabilityStatusResource extends Resource
{
    protected static ?string $model = AvailabilityStatus::class;

    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSignal;

    protected static ?int $navigationSort = 13;

    protected static ?string $slug = 'availability-statuses';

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
        return __('catalog::admin.availability.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('catalog::admin.availability.plural');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('catalog.manage') ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        $t = fn (string $key) => __('catalog::admin.availability.'.$key);

        return $schema->columns(1)->components([
            View::make('catalog::filament.previews.availability'),
            TextInput::make('name')->label($t('name'))->required()->markAsRequired(false)->maxLength(60)->placeholder($t('name_placeholder'))
                ->live(onBlur: true)->afterStateUpdated(TranslationFields::fillEmpty('name')),
            ColorSwatches::make('color')->label($t('color'))->required()->markAsRequired(false)->default('#16A34A')->hideCode()
                ->swatches(['#16A34A', '#0891B2', '#2563EB', '#7C3AED', '#CA8A04', '#EA580C', '#DC2626', '#6B7280']),
            Toggle::make('is_purchasable')->label($t('is_purchasable'))->helperText($t('is_purchasable_short_help'))->default(true)->live(),
            TranslationFields::rows('name', fn (string $name) => TextInput::make($name)->maxLength(60), collapsedBelowDesktop: true),
        ]);
    }

    /**
     * Upozornenia stavu: nepoužitý (odkaz na produkty), chýbajúci preklad (odkaz na úpravu).
     *
     * @return list<array{text: string, tone?: string, fix?: string, url?: string}>
     */
    public static function warnings(AvailabilityStatus $record): array
    {
        return [
            ...((int) $record->products_count === 0 ? [[
                'text' => __('catalog::admin.availability.unused_warning'),
                'fix' => __('catalog::admin.availability.assign_products'),
                'url' => ProductResource::getUrl('index'),
            ]] : []),
            ...AdminColumns::missingTranslation($record, url: self::getUrl('index', ['edit' => $record->getKey()])),
        ];
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $key) => __('catalog::admin.availability.'.$key);
        $count = fn (AvailabilityStatus $record) => (int) $record->products_count === 0
            ? __('admin.list.no_products')
            : trans_choice('admin.list.products_count', (int) $record->products_count, ['count' => (int) $record->products_count]);

        return $table
            ->columns([
                AdminColumns::dragHandle(),
                AdminColumns::coloredName('name', $t('column_name'))->width('10.75rem'),
                AdminColumns::swatch('color', $t('color'))->width('7.75rem')->visibleFrom('xl'),
                TextColumn::make('is_purchasable')->label($t('is_purchasable'))
                    ->formatStateUsing(fn (bool $state) => $state ? __('admin.list.yes') : __('admin.list.no'))
                    ->icon(fn (bool $state) => $state ? Heroicon::Check : Heroicon::XMark)
                    ->color(fn (bool $state) => $state ? null : 'gray')
                    ->iconColor(fn (bool $state) => $state ? 'success' : 'gray')
                    ->extraCellAttributes(['class' => 'admin-yn-cell'])
                    ->width('7.125rem'),
                AdminColumns::usage('products_count', __('admin.list.usage'))->sortable(false),
                AdminColumns::warnings(fn (AvailabilityStatus $record) => self::warnings($record))->width('6.5rem'),
                AdminColumns::mobileRow(
                    tile: fn (AvailabilityStatus $record) => ['bg' => self::tint($record->color), 'dot' => $record->color],
                    title: fn (AvailabilityStatus $record) => $record->name,
                    meta: fn (AvailabilityStatus $record) => $t($record->is_purchasable ? 'purchasable_yes' : 'purchasable_no').' · '.$count($record),
                    warnings: fn (AvailabilityStatus $record) => self::warnings($record),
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
                            ->mutateRecordDataUsing(fn (array $data, AvailabilityStatus $record) => FillsContentTranslations::contentTranslationsForForm($record, $data)),
                        Action::make('showProducts')->label($t('show_products'))->icon(Heroicon::OutlinedSquares2x2)->color('gray')
                            ->url(fn (AvailabilityStatus $record) => ProductResource::getUrl('index', ['filters' => ['availabilityStatus' => ['values' => [$record->getKey()]]]])),
                    ])->dropdown(false),
                    DeleteAction::make(),
                ])->icon(Heroicon::EllipsisHorizontal)->color('gray'),
            ])
            ->paginated(false);
    }

    /** Farba stavu s 12 % priehľadnosťou (podklad dlaždice na mobile). */
    private static function tint(?string $hex): string
    {
        $hex = ltrim((string) $hex, '#');

        if (strlen($hex) !== 6 || ! ctype_xdigit($hex)) {
            return 'rgb(107 114 128 / 0.12)';
        }

        [$r, $g, $b] = array_map('hexdec', str_split($hex, 2));

        return "rgb({$r} {$g} {$b} / 0.12)";
    }

    public static function getPages(): array
    {
        return ['index' => ManageAvailabilityStatuses::route('/')];
    }
}
