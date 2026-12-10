<?php

namespace Modules\Catalog\Filament\Resources\AvailabilityStatuses;

use App\Filament\AdminGroup;
use App\Filament\Concerns\FillsContentTranslations;
use App\Filament\Forms\ColorSwatches;
use App\Filament\Forms\TranslationFields;
use App\Filament\Tables\AdminColumns;
use BackedEnum;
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
            TextInput::make('name')->label($t('name'))->required()->maxLength(60)->placeholder($t('name_placeholder')),
            ColorSwatches::make('color')->label($t('color'))->required()->default('#16A34A')
                ->swatches(['#16A34A', '#0891B2', '#2563EB', '#4F46E5', '#CA8A04', '#EA580C', '#DC2626', '#6B7280']),
            Toggle::make('is_purchasable')->label($t('is_purchasable'))->helperText($t('is_purchasable_help'))->default(true),
            TranslationFields::section([
                'name' => fn (string $name) => TextInput::make($name)->label($t('name'))->maxLength(60),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $key) => __('catalog::admin.availability.'.$key);

        return $table
            ->columns([
                AdminColumns::coloredName('name', $t('name')),
                AdminColumns::swatch('color', $t('color')),
                TextColumn::make('is_purchasable')->label($t('is_purchasable'))
                    ->formatStateUsing(fn (bool $state) => $state ? __('admin.list.yes') : __('admin.list.no'))
                    ->icon(fn (bool $state) => $state ? Heroicon::Check : Heroicon::XMark)
                    ->iconColor(fn (bool $state) => $state ? 'success' : 'gray'),
                AdminColumns::usage('products_count', __('admin.list.usage')),
                AdminColumns::warnings(fn (AvailabilityStatus $record) => [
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
                    EditAction::make()->mutateRecordDataUsing(fn (array $data, AvailabilityStatus $record) => FillsContentTranslations::contentTranslationsForForm($record, $data)),
                    DeleteAction::make(),
                ])->icon(Heroicon::EllipsisHorizontal)->color('gray'),
            ])
            ->paginated(false);
    }

    public static function getPages(): array
    {
        return ['index' => ManageAvailabilityStatuses::route('/')];
    }
}
