<?php

namespace Modules\Reservations\Filament\Resources\Services;

use App\Filament\Concerns\FillsContentTranslations;
use App\Filament\Forms\MoneyInput;
use App\Filament\Forms\TranslationFields;
use App\Filament\Tables\AdminColumns;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use Modules\Reservations\Filament\ReservationsNav;
use Modules\Reservations\Filament\Resources\Bookings\BookingResource;
use Modules\Reservations\Filament\Resources\Services\Pages\ManageServices;
use Modules\Reservations\Models\BookingResource as StaffResource;
use Modules\Reservations\Models\BookingService;

class ServiceResource extends Resource
{
    use ReservationsNav;

    protected static ?string $model = BookingService::class;

    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?int $navigationSort = 51;

    protected static ?string $slug = 'reservation-services';

    public static function getModelLabel(): string
    {
        return __('reservations::admin.services.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('reservations::admin.services.plural');
    }

    public static function form(Schema $schema): Schema
    {
        $t = fn (string $key) => __('reservations::admin.services.'.$key);

        return $schema->columns(2)->components([
            TextInput::make('name')->label($t('name'))->required()->maxLength(120),
            Select::make('resources')->label($t('resources'))->helperText($t('resources_help'))->relationship('resources', 'name')->multiple()->preload(),
            Textarea::make('description')->label($t('description'))->rows(2)->maxLength(1000)->columnSpanFull(),
            TextInput::make('category')->label($t('category'))->helperText($t('category_help'))->maxLength(60),
            FileUpload::make('image')->label($t('image'))->disk('public')->directory('services')->visibility('public')
                ->image()->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])->maxSize(8192)->imageResizeTargetWidth('1600')->imageResizeMode('contain')->imageResizeUpscale(false),
            TextInput::make('duration_minutes')->label($t('duration'))->required()->integer()->minValue(5)->maxValue(1440)->suffix('min')->default(60),
            TextInput::make('buffer_minutes')->label($t('buffer'))->helperText($t('buffer_help'))->integer()->minValue(0)->maxValue(240)->suffix('min')->default(0),
            TextInput::make('capacity')->label($t('capacity'))->helperText($t('capacity_help'))->required()->integer()->minValue(1)->maxValue(500)->default(1),
            MoneyInput::make('price')->label($t('price'))->default(0),
            Select::make('payment_mode')->label($t('payment_mode'))->selectablePlaceholder(false)->default('on_site')->live()
                ->options(collect(['on_site', 'deposit', 'prepay'])->mapWithKeys(fn ($m) => [$m => $t('payment_modes.'.$m)])->all()),
            MoneyInput::make('deposit')->label($t('deposit'))->visible(fn ($get) => $get('payment_mode') === 'deposit'),
            Toggle::make('is_active')->label($t('is_active'))->default(true),
            TranslationFields::section([
                'name' => fn (string $name) => TextInput::make($name)->label($t('name'))->maxLength(120),
                'description' => fn (string $name) => Textarea::make($name)->label($t('description'))->rows(2)->maxLength(1000),
                'category' => fn (string $name) => TextInput::make($name)->label($t('category'))->maxLength(60),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $key) => __('reservations::admin.services.'.$key);

        return $table
            ->columns([
                // Telefón (F-M-RezSluzby): farebná dlaždica, názov a „trvanie · cena · kategória“.
                AdminColumns::mobileRow(
                    tile: fn (BookingService $record) => [...AdminColumns::paletteTone((int) $record->getKey() - 1), 'text' => mb_strtoupper(mb_substr($record->name, 0, 1))],
                    title: fn (BookingService $record) => $record->name,
                    meta: fn (BookingService $record) => collect([$record->duration_minutes.' min', format_price($record->price, $record->currency), $record->category])->filter()->join(' · '),
                    badge: fn (BookingService $record) => $record->is_active ? null : __('reservations::admin.inactive_f'),
                ),
                ImageColumn::make('image')->label('')->disk('public')->square()->size(44)->extraCellAttributes(['data-mobile' => 'hidden']),
                TextColumn::make('name')->label($t('name'))->weight('medium')->description(fn (BookingService $record) => $record->category)->extraCellAttributes(['data-mobile' => 'hidden']),
                TextColumn::make('duration_minutes')->label($t('duration'))->suffix(' min')->color('gray')->extraCellAttributes(['data-mobile' => 'hidden']),
                TextColumn::make('price')->label($t('price'))->alignEnd()->weight('medium')->formatStateUsing(fn (BookingService $record) => format_price($record->price, $record->currency))->extraCellAttributes(['data-mobile' => 'hidden']),
                TextColumn::make('resources')->label($t('resources'))
                    ->state(fn (BookingService $record) => $record->resources->pluck('id')->all())
                    ->formatStateUsing(function (BookingService $record) {
                        $colors = StaffResource::colors();

                        return new HtmlString('<span class="admin-dots">'.$record->resources->map(fn ($resource) => '<i title="'.e($resource->name).'" style="background: '.e($colors[$resource->id] ?? '#64748b').'"></i>')->implode('').'</span>');
                    })
                    ->placeholder('—'),
                ToggleColumn::make('is_active')->label($t('is_active'))->extraCellAttributes(['data-mobile' => 'hidden']),
            ])
            ->defaultSort('position')->reorderable('position')
            ->recordActions([
                ActionGroup::make([
                    EditAction::make()->mutateRecordDataUsing(fn (array $data, BookingService $record) => FillsContentTranslations::contentTranslationsForForm($record, $data)),
                    DeleteAction::make(),
                ])->icon(Heroicon::EllipsisHorizontal)->color('gray'),
            ])
            ->paginated(false);
    }

    public static function getPages(): array
    {
        return ['index' => ManageServices::route('/')];
    }

    /** V menu pod položkou „BookingResource“ (zobrazí sa po jej otvorení), aby bolo hlavné menu krátke. */
    public static function getNavigationParentItem(): ?string
    {
        return BookingResource::getNavigationLabel();
    }
}
