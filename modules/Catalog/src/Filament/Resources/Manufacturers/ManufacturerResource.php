<?php

namespace Modules\Catalog\Filament\Resources\Manufacturers;

use App\Filament\AdminGroup;
use App\Filament\Forms\TranslationFields;
use App\Filament\Tables\AdminColumns;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Table;
use Modules\Catalog\CustomFields\CustomField;
use Modules\Catalog\CustomFields\CustomFieldsSection;
use Modules\Catalog\CustomFields\CustomFieldValues;
use Modules\Catalog\Filament\Resources\Manufacturers\Pages\ManageManufacturers;
use Modules\Catalog\Models\Manufacturer;
use UnitEnum;

class ManufacturerResource extends Resource
{
    protected static ?string $model = Manufacturer::class;

    // Slovenčina a čeština nepíšu názvy veľkými začiatočnými písmenami každého slova.
    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?int $navigationSort = 30;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminGroup::Catalog;
    }

    public static function getModelLabel(): string
    {
        return __('catalog::admin.manufacturer.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('catalog::admin.manufacturer.plural');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('catalog.manage') ?? false;
    }

    /**
     * Polia formulára (použité aj pri rýchlom vytvorení výrobcu priamo vo formulári produktu).
     *
     * @return array<int, mixed>
     */
    public static function formFields(): array
    {
        $t = fn (string $key) => __('catalog::admin.manufacturer.'.$key);

        return [
            TextInput::make('name')->label($t('name'))->required()->maxLength(200),
            Textarea::make('address')->label($t('address'))->helperText($t('address_help'))->rows(2)->maxLength(500),
            TextInput::make('email')->label($t('email'))->email()->maxLength(255),
            TextInput::make('website')->label($t('website'))->url()->maxLength(255),
            Textarea::make('eu_responsible_person')->label($t('eu_responsible_person'))->helperText($t('eu_responsible_person_help'))->rows(3)->maxLength(1000),
            Textarea::make('safety_info')->label($t('safety_info'))->helperText($t('safety_info_help'))->rows(3)->maxLength(5000),
            TranslationFields::section(['safety_info' => fn (string $name) => Textarea::make($name)->label($t('safety_info'))->rows(3)->maxLength(5000)]),
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([...self::formFields(), CustomFieldsSection::make(CustomField::MANUFACTURER)]);
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $key) => __('catalog::admin.manufacturer.'.$key);

        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('products'))
            ->columns([
                ViewColumn::make('avatar')->label('')->view('filament.tables.initials')->width('1%'),
                TextColumn::make('name')->label($t('name'))->weight('semibold')->searchable()->sortable()
                    ->description(fn (Manufacturer $record) => filled($record->website)
                        ? preg_replace('#^https?://(www\.)?|/$#', '', $record->website)
                        : ($record->email ?: $t('no_website'))),
                TextColumn::make('email')->label($t('email'))->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                AdminColumns::usage('products_count', __('admin.list.products')),
                AdminColumns::warnings(fn (Manufacturer $record) => [
                    ...(blank($record->address) ? [['text' => $t('no_address')]] : []),
                    ...((int) $record->products_count === 0 ? [['text' => __('admin.list.unused_warning')]] : []),
                ]),
            ])
            ->searchPlaceholder($t('search'))
            ->defaultSort('name')
            ->recordActions([
                ActionGroup::make([
                    EditAction::make()
                        ->mutateRecordDataUsing(fn (array $data, Manufacturer $record) => [...$data, 'custom_fields' => app(CustomFieldValues::class)->get(CustomField::MANUFACTURER, $record->id)])
                        ->using(fn (Manufacturer $record, array $data) => self::saveWithCustomFields($record, $data)),
                    DeleteAction::make(),
                ])->icon(Heroicon::EllipsisHorizontal)->color('gray'),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageManufacturers::route('/')];
    }

    /**
     * Uloženie výrobcu aj s vlastnými poľami (nie sú stĺpcami tabuľky).
     *
     * @param  array<string, mixed>  $data
     */
    public static function saveWithCustomFields(Manufacturer $record, array $data): Manufacturer
    {
        $values = $data['custom_fields'] ?? null;
        unset($data['custom_fields']);

        $record->fill($data)->save();

        if (is_array($values)) {
            app(CustomFieldValues::class)->save(CustomField::MANUFACTURER, $record->id, $values);
        }

        return $record;
    }
}
