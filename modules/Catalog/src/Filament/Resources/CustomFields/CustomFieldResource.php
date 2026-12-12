<?php

namespace Modules\Catalog\Filament\Resources\CustomFields;

use App\Core\Content\ShopLocales;
use App\Filament\AdminGroup;
use App\Filament\Concerns\FillsContentTranslations;
use App\Filament\Forms\TranslationFields;
use App\Filament\Tables\AdminColumns;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ReplicateAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Modules\Catalog\CatalogFeatures;
use Modules\Catalog\CustomFields\CustomField;
use Modules\Catalog\CustomFields\CustomFieldType;
use Modules\Catalog\Filament\Resources\CustomFields\Pages\ManageCustomFields;
use Modules\Catalog\Filament\Resources\Products\ProductResource;
use UnitEnum;

class CustomFieldResource extends Resource
{
    protected static ?string $model = CustomField::class;

    // Slovenčina a čeština nepíšu názvy veľkými začiatočnými písmenami každého slova.
    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static ?int $navigationSort = 14;

    protected static ?string $slug = 'custom-fields';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminGroup::Catalog;
    }

    public static function getModelLabel(): string
    {
        return __('catalog::admin.custom_fields.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('catalog::admin.custom_fields.plural');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('catalog.manage') ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        $t = fn (string $key) => __('catalog::admin.custom_fields.'.$key);
        $type = fn (Get $get) => $get('type') instanceof CustomFieldType ? $get('type') : CustomFieldType::tryFrom((string) $get('type'));

        $locales = app(ShopLocales::class);

        return $schema->columns(1)->components([
            TextInput::make('name')->label($t('name'))->placeholder($t('name_placeholder'))->required()->markAsRequired(false)->maxLength(80),
            // Typ hodnoty a jednotka v jednom riadku (F-Parametre: 1fr + 96 px).
            Grid::make(2)->extraAttributes(['class' => 'admin-panel-pair admin-pair'])->schema([
                Select::make('type')->label($t('type'))->options(CustomFieldType::class)->required()->markAsRequired(false)->live()->native(false)
                    ->default(CustomFieldType::Select->value)->selectablePlaceholder(false)
                    ->prefixIcon(fn (Get $get) => $type($get)?->getIcon())->inlinePrefix()->inlineSuffix()
                    ->disabledOn('edit')
                    ->suffixIcon(fn (string $operation) => $operation === 'edit' ? Heroicon::OutlinedLockClosed : null)
                    ->helperText(fn (string $operation) => $operation === 'edit' ? $t('type_locked') : null),
                TextInput::make('unit')->label($t('unit'))->placeholder($t('unit_placeholder'))->maxLength(32)
                    ->visible(fn (Get $get) => in_array($type($get), [CustomFieldType::Number, CustomFieldType::Text, CustomFieldType::Select], true)),
            ]),
            // Možnosti ako čipy; na tablete a mobile zbalený riadok „Možnosti“ s ich zoznamom.
            Section::make($t('options'))->contained(false)
                ->extraAttributes(['class' => 'admin-tr-rows admin-tr-rows-collapsible admin-cf-options'])
                ->collapsible()->collapsed()->icon(Heroicon::OutlinedListBullet)
                ->description(fn (Get $get) => collect($get('options') ?? [])->pluck('label')->filter()->implode(', ') ?: $t('options_none'))
                ->visible(fn (Get $get) => (bool) $type($get)?->hasOptions())
                ->schema([
                    Repeater::make('options')->label($t('options'))->hiddenLabel()
                        ->schema([
                            TextInput::make('label')->label($t('option_label'))->hiddenLabel()->placeholder($t('option_label'))->required()->maxLength(80)
                                ->live(onBlur: true)->extraInputAttributes(['size' => 1]),
                            TextInput::make('key')->hidden()->dehydrated(),
                        ])
                        ->addActionLabel($t('add_option'))
                        ->addAction(fn (Action $action) => $action->icon(Heroicon::Plus))
                        ->deleteAction(fn (Action $action) => $action->icon(Heroicon::XMark)->color('gray'))
                        ->reorderable(false)
                        ->minItems(1)
                        ->live(),
                ]),
            Toggle::make('is_filterable')->label($t('is_filterable'))->helperText($t('is_filterable_help'))->default(true)
                ->visible(fn (Get $get) => (bool) $type($get)?->isFilterable() && ($get('entity') ?? CustomField::PRODUCT) === CustomField::PRODUCT),
            Toggle::make('is_required')->label($t('is_required'))->helperText($t('is_required_help')),
            // Ďalšie nastavenia zobrazenia v zbalenom riadku „Zobrazenie“.
            Section::make($t('display_section'))->contained(false)
                ->extraAttributes(['class' => 'admin-tr-rows admin-acc admin-cf-display'])
                ->collapsible()->collapsed()->icon(Heroicon::OutlinedEye)
                ->description(fn (Get $get) => self::displaySummary($get))
                ->schema([
                    Select::make('entity')->label($t('entity'))->helperText($t('entity_help'))
                        ->options(collect(CustomField::ENTITIES)->mapWithKeys(fn ($entity) => [$entity => $t('entities.'.$entity)])->all())
                        ->default(CustomField::PRODUCT)->required()->native(false)->disabledOn('edit')->live()
                        ->visible(fn () => CatalogFeatures::enabled('extra_custom_fields')),
                    Select::make('display')->label(__('catalog::admin.cf_display.label'))->selectablePlaceholder(false)->default('parameters')->live()
                        ->options(['parameters' => __('catalog::admin.cf_display.parameters'), 'under_stock' => __('catalog::admin.cf_display.under_stock')])
                        ->visible(fn (Get $get) => ($get('entity') ?? CustomField::PRODUCT) === CustomField::PRODUCT),
                    Toggle::make('is_visible')->label($t('is_visible'))->helperText($t('is_visible_help'))->default(true)->live(),
                    TextInput::make('group')->label($t('group'))->helperText($t('group_help'))->maxLength(60)->live(onBlur: true)
                        ->visible(fn (Get $get) => ($get('entity') ?? CustomField::PRODUCT) === CustomField::PRODUCT),
                    TextInput::make('help')->label($t('help'))->maxLength(200),
                    Select::make('compare_best')->label($t('compare_best'))->helperText($t('compare_best_help'))
                        ->options(['max' => $t('compare_best_max'), 'min' => $t('compare_best_min')])->placeholder($t('compare_best_none'))
                        ->visible(fn (Get $get) => $type($get) === CustomFieldType::Number && CatalogFeatures::enabled('comparison')),
                    Toggle::make('is_translatable')->label($t('is_translatable'))->helperText($t('is_translatable_help'))
                        ->visible(fn (Get $get) => in_array($type($get), [CustomFieldType::Text, CustomFieldType::Textarea], true)),
                ]),
            // Preklady: jazyk, v ktorom sa upravuje názov, nápoveda a možnosti (pri viacjazyčnom obchode).
            Section::make(__('admin.translations.section'))->contained(false)
                ->extraAttributes(['class' => 'admin-tr-rows admin-acc'])
                ->collapsible()->collapsed()->icon(Heroicon::OutlinedLanguage)
                ->description(fn (string $operation) => $operation === 'edit' ? TranslationFields::otherLocalesLabel() : $t('translations_after_save'))
                ->visible(fn () => $locales->isMultilingual())
                ->schema([
                    Select::make('editing_locale')->label(__('admin.translations.language_short'))->helperText($t('editing_locale_help'))
                        ->options(collect($locales->enabled())->mapWithKeys(fn ($locale) => [$locale => $locales->label($locale)])->all())
                        ->default($locales->default())->selectablePlaceholder(false)->native(false)->live()
                        ->dehydrated(true)
                        ->visible(fn (string $operation) => $operation === 'edit')
                        ->afterStateUpdated(function (?string $state, Set $set, ?CustomField $record): void {
                            if ($record === null || $state === null) {
                                return;
                            }

                            $record->useContentLocale($state);
                            $set('name', $record->getTranslation('name', $state, false) ?: null);
                            $set('help', $record->getTranslation('help', $state, false) ?: null);
                            $set('group', $record->getTranslation('group', $state, false) ?: null);
                            $set('options', self::fillOptions([], $record)['options']);
                            $record->useContentLocale(null);
                        }),
                    Text::make($t('translations_after_save_help'))->color('gray')
                        ->visible(fn (string $operation) => $operation !== 'edit'),
                ]),
        ]);
    }

    /** Popis riadku „Zobrazenie“: skupina a miesto zobrazenia („Rozmery · v tabuľke parametrov“). */
    private static function displaySummary(Get $get): string
    {
        $place = ! ($get('is_visible') ?? true)
            ? __('catalog::admin.custom_fields.display_hidden')
            : __('catalog::admin.custom_fields.display_'.(($get('display') ?? 'parameters') === 'under_stock' ? 'under_stock' : 'parameters'));
        $group = trim((string) $get('group'));

        return $group !== '' ? $group.' · '.Str::lcfirst($place) : $place;
    }

    /**
     * Upozornenia parametra: bez možností, nevyplnený pri žiadnom produkte, chýbajúci preklad.
     *
     * @return list<array{text: string, tone?: string, fix?: string, url?: string}>
     */
    public static function warnings(CustomField $record): array
    {
        $t = fn (string $key) => __('catalog::admin.custom_fields.'.$key);

        return [
            ...($record->type->hasOptions() && count($record->options ?? []) === 0 ? [[
                'text' => $t('no_options'),
                'fix' => __('filament-actions::edit.single.label'),
                'url' => self::getUrl('index', ['edit' => $record->getKey()]),
            ]] : []),
            ...($record->entity === CustomField::PRODUCT && (int) $record->values_count === 0 ? [[
                'text' => $t('unused_warning'),
                'fix' => $t('show_products'),
                'url' => ProductResource::getUrl('index'),
            ]] : []),
            ...AdminColumns::missingTranslation($record, url: self::getUrl('index', ['edit' => $record->getKey()])),
        ];
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $key) => __('catalog::admin.custom_fields.'.$key);

        return $table
            ->modifyQueryUsing(fn ($query) => (CatalogFeatures::enabled('extra_custom_fields') ? $query : $query->where('entity', CustomField::PRODUCT))
                ->withCount('values'))
            ->columns([
                AdminColumns::dragHandle(),
                // Názov a pod ním ikona s typom hodnoty.
                TextColumn::make('name')->label($t('label'))->searchable()
                    ->formatStateUsing(fn (CustomField $record) => new HtmlString(
                        '<span class="admin-cf-name"><span class="admin-cf-title">'.e($record->name).'</span>'
                        .'<span class="admin-cf-type">'.$record->type->svg(13).e($record->type->getLabel()).'</span></span>'
                    ))
                    ->extraCellAttributes(['data-mobile' => 'hidden']),
                TextColumn::make('entity')->label($t('entity'))
                    ->formatStateUsing(fn (string $state) => $t('entities_short.'.$state))
                    ->extraCellAttributes(['class' => 'admin-cf-entity', 'data-mobile' => 'hidden'])
                    ->width('10.25rem')->visibleFrom('xl'),
                TextColumn::make('is_filterable')->label($t('filter_short'))->alignCenter()
                    ->formatStateUsing(fn (bool $state) => new HtmlString($state
                        ? '<svg class="admin-cf-funnel" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-label="'.e($t('is_filterable')).'"><path d="M3 5h18l-7 8v6l-4 2v-8z"/></svg>'
                        : '<svg class="admin-cf-nofilter" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>'))
                    ->extraCellAttributes(['class' => 'admin-cf-filter', 'data-mobile' => 'hidden'])
                    ->width('4.625rem'),
                AdminColumns::warnings(fn (CustomField $record) => self::warnings($record))->width('6.5rem'),
                AdminColumns::mobileRow(
                    tile: fn (CustomField $record) => [...$record->type->tone(), 'icon' => $record->type->svg(18)],
                    title: fn (CustomField $record) => $record->name,
                    meta: fn (CustomField $record) => collect([
                        $record->type->getLabel(),
                        $record->unit,
                        $record->is_filterable ? $t('filter_meta') : null,
                    ])->filter()->implode(' · '),
                    warnings: fn (CustomField $record) => self::warnings($record),
                ),
            ])
            ->searchPlaceholder($t('search'))
            ->defaultSort('position')
            ->reorderable('position')
            ->recordActions([
                ActionGroup::make([
                    ActionGroup::make([
                        EditAction::make()->icon(Heroicon::OutlinedPencilSquare)->color('gray')
                            ->mutateRecordDataUsing(fn (array $data, CustomField $record) => self::fillOptions(
                                FillsContentTranslations::contentTranslationsForForm($record, $data), $record,
                            )),
                        ReplicateAction::make()->label($t('duplicate'))->icon(Heroicon::OutlinedDocumentDuplicate)->color('gray')
                            ->excludeAttributes(['key', 'values_count'])
                            ->beforeReplicaSaved(function (CustomField $replica): void {
                                $replica->key = null;
                                $replica->position = (int) CustomField::query()->max('position') + 1;
                            }),
                        Action::make('showProducts')->label($t('show_products'))->icon(Heroicon::OutlinedCube)->color('gray')
                            ->visible(fn (CustomField $record) => $record->entity === CustomField::PRODUCT)
                            ->url(fn (CustomField $record) => ProductResource::getUrl('index', ['filters' => ['customField' => ['value' => $record->getKey()]]])),
                    ])->dropdown(false),
                    DeleteAction::make(),
                ])->icon(Heroicon::EllipsisHorizontal)->color('gray'),
            ])
            ->emptyStateDescription($t('empty_help'))
            ->paginated(false);
    }

    /**
     * Názvy možností vo formulári v jazyku obsahu.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function fillOptions(array $data, CustomField $record): array
    {
        $labels = $record->optionLabels();
        $data['options'] = collect($record->options ?? [])->map(fn ($option) => ['key' => $option['key'], 'label' => $labels[$option['key']] ?? ''])->all();

        return $data;
    }

    public static function getPages(): array
    {
        return ['index' => ManageCustomFields::route('/')];
    }

    /** V menu pod položkou „ProductResource“ (zobrazí sa po jej otvorení), aby bolo hlavné menu krátke. */
    public static function getNavigationParentItem(): ?string
    {
        return ProductResource::getNavigationLabel();
    }
}
