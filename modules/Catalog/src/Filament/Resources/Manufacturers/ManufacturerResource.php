<?php

namespace Modules\Catalog\Filament\Resources\Manufacturers;

use App\Filament\AdminGroup;
use App\Filament\Forms\TranslationFields;
use App\Filament\Tables\AdminColumns;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Modules\Catalog\CustomFields\CustomField;
use Modules\Catalog\CustomFields\CustomFieldsSection;
use Modules\Catalog\CustomFields\CustomFieldValues;
use Modules\Catalog\Filament\Resources\Manufacturers\Pages\ManageManufacturers;
use Modules\Catalog\Filament\Resources\Products\ProductResource;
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
        // Prvý riadok textu ako popis zbaleného riadku.
        $firstLine = fn (?string $text, string $empty) => Str::limit(trim(strtok(trim((string) $text), "\n") ?: ''), 60) ?: $t($empty);

        return [
            TextInput::make('name')->label($t('name'))->placeholder($t('name_placeholder'))->required()->markAsRequired(false)->maxLength(200),
            Textarea::make('address')->label($t('address'))->placeholder($t('address_placeholder'))->helperText($t('address_help'))->rows(2)->autosize()->maxLength(500),
            Grid::make(2)->extraAttributes(['class' => 'admin-panel-pair admin-pair-stack-mobile'])->schema([
                TextInput::make('email')->label($t('email'))->placeholder($t('email_placeholder'))->email()->maxLength(255),
                // Web aj bez „https://“ (ako v návrhu „vyrobca.sk“); uloží sa s ním.
                TextInput::make('website')->label($t('website'))->placeholder($t('website_placeholder'))->maxLength(255)
                    ->rule(fn () => function (string $attribute, mixed $value, Closure $fail) use ($t): void {
                        if (filled($value) && filter_var(self::normalizeWebsite((string) $value), FILTER_VALIDATE_URL) === false) {
                            $fail($t('website_invalid'));
                        }
                    })
                    ->dehydrateStateUsing(fn (?string $state) => filled($state) ? self::normalizeWebsite($state) : null),
            ]),
            Section::make($t('eu_responsible_person'))->contained(false)
                ->extraAttributes(['class' => 'admin-tr-rows admin-acc'])
                ->collapsible()->collapsed()->icon(Heroicon::OutlinedShieldCheck)
                ->description(fn (Get $get) => $firstLine($get('eu_responsible_person'), 'eu_responsible_person_empty'))
                ->schema([
                    Textarea::make('eu_responsible_person')->hiddenLabel()->label($t('eu_responsible_person'))->helperText($t('eu_responsible_person_help'))
                        ->rows(3)->maxLength(1000)->live(onBlur: true),
                ]),
            Section::make($t('safety_info'))->contained(false)
                ->extraAttributes(['class' => 'admin-tr-rows admin-acc'])
                ->collapsible()->collapsed()->icon(Heroicon::OutlinedExclamationTriangle)
                ->description(fn (Get $get) => $firstLine($get('safety_info'), 'safety_info_empty'))
                ->schema([
                    Textarea::make('safety_info')->hiddenLabel()->label($t('safety_info'))->helperText($t('safety_info_help'))
                        ->rows(3)->maxLength(5000)->live(onBlur: true),
                ]),
            TranslationFields::rows('safety_info', fn (string $name) => Textarea::make($name)->rows(3)->maxLength(5000), collapsed: true),
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([...self::formFields(), CustomFieldsSection::make(CustomField::MANUFACTURER)]);
    }

    /** Doplní „https://“ k webu zadanému bez neho. */
    public static function normalizeWebsite(string $website): string
    {
        $website = trim($website);

        return preg_match('#^https?://#i', $website) ? $website : 'https://'.$website;
    }

    /**
     * Upozornenia výrobcu: chýbajúca adresa (GPSR) a žiadny produkt.
     *
     * @return list<array{text: string, tone?: string, fix?: string, url?: string}>
     */
    public static function warnings(Manufacturer $record): array
    {
        $t = fn (string $key) => __('catalog::admin.manufacturer.'.$key);

        return [
            ...(blank($record->address) ? [[
                'text' => $t('no_address'),
                'fix' => $t('add_address'),
                'url' => self::getUrl('index', ['edit' => $record->getKey()]),
            ]] : []),
            ...((int) $record->products_count === 0 ? [[
                'text' => $t('unused_warning'),
                'fix' => $t('assign_products'),
                'url' => ProductResource::getUrl('index'),
            ]] : []),
        ];
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $key) => __('catalog::admin.manufacturer.'.$key);
        $website = fn (Manufacturer $record) => filled($record->website) ? preg_replace('#^https?://(www\.)?|/$#', '', $record->website) : null;
        $count = fn (Manufacturer $record) => (int) $record->products_count === 0
            ? __('admin.list.no_products')
            : trans_choice('admin.list.products_count', (int) $record->products_count, ['count' => (int) $record->products_count]);

        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('products'))
            ->columns([
                AdminColumns::dragHandle(),
                AdminColumns::initialsName('name', $t('column_name'), fn (Manufacturer $record) => $website($record) ?? $t('no_website'))
                    ->searchable(),
                AdminColumns::usage('products_count', __('admin.list.products'))->sortable(false)->width('9.625rem'),
                AdminColumns::warnings(fn (Manufacturer $record) => self::warnings($record))->width('6.5rem'),
                AdminColumns::mobileRow(
                    tile: fn (Manufacturer $record) => [...AdminColumns::paletteTone((int) $record->getKey() - 1), 'text' => AdminColumns::initials($record->name)],
                    title: fn (Manufacturer $record) => $record->name,
                    meta: fn (Manufacturer $record) => collect([$count($record), $website($record)])->filter()->implode(' · '),
                    warnings: fn (Manufacturer $record) => self::warnings($record),
                ),
            ])
            ->searchPlaceholder($t('search'))
            ->defaultSort('position')
            ->reorderable('position')
            ->recordActions([
                ActionGroup::make([
                    ActionGroup::make([
                        EditAction::make()->icon(Heroicon::OutlinedPencilSquare)->color('gray')
                            ->mutateRecordDataUsing(fn (array $data, Manufacturer $record) => [...$data, 'custom_fields' => app(CustomFieldValues::class)->get(CustomField::MANUFACTURER, $record->id)])
                            ->using(fn (Manufacturer $record, array $data) => self::saveWithCustomFields($record, $data)),
                        Action::make('showProducts')->label($t('show_products'))->icon(Heroicon::OutlinedCube)->color('gray')
                            ->url(fn (Manufacturer $record) => ProductResource::getUrl('index', ['filters' => ['manufacturer' => ['values' => [$record->getKey()]]]])),
                    ])->dropdown(false),
                    DeleteAction::make(),
                ])->icon(Heroicon::EllipsisHorizontal)->color('gray'),
            ])
            ->paginated(false);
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
