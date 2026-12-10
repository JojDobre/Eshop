<?php

namespace Modules\Customers\Filament\Resources\Customers;

use App\Core\Support\CurrencyContext;
use App\Core\Support\Price;
use App\Filament\AdminGroup;
use App\Models\CustomerGroup;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Unique;
use Modules\Catalog\CustomFields\CustomField;
use Modules\Catalog\CustomFields\CustomFieldsSection;
use Modules\Customers\CustomerSettings;
use Modules\Customers\Filament\Resources\Customers\Pages\EditCustomer;
use Modules\Customers\Filament\Resources\Customers\Pages\ListCustomers;
use Modules\Customers\Filament\Resources\Customers\RelationManagers\OrdersRelationManager;
use Modules\Customers\Models\Customer;
use UnitEnum;

class CustomerResource extends Resource
{
    protected static ?string $model = Customer::class;

    // Slovenčina a čeština nepíšu názvy veľkými začiatočnými písmenami každého slova.
    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 11;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminGroup::Sales;
    }

    public static function getModelLabel(): string
    {
        return __('customers::admin.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('customers::admin.plural');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('customers.manage') ?? false;
    }

    public static function canCreate(): bool
    {
        // Účet si zakladá zákazník sám (súhlas s podmienkami, vlastné heslo).
        return false;
    }

    /**
     * @return list<string>
     */
    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'email', 'phone'];
    }

    public static function form(Schema $schema): Schema
    {
        $t = fn (string $key) => __('customers::admin.'.$key);
        $address = fn (?array $address) => collect([
            $address['name'] ?? null, $address['company'] ?? null, $address['street'] ?? null,
            trim(($address['zip'] ?? '').' '.($address['city'] ?? '')),
            filled($address['country'] ?? null) ? __('countries.'.$address['country']) : null,
        ])->filter()->implode("\n") ?: '—';

        return $schema->columns(3)->components([
            Section::make($t('section_account'))->columnSpan(2)->columns(2)->schema([
                TextInput::make('name')->label($t('name'))->required()->maxLength(120),
                TextInput::make('email')->label($t('email'))->email()->required()->maxLength(255)
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule) => $rule)
                    ->dehydrateStateUsing(fn (string $state) => Str::lower(trim($state))),
                TextInput::make('phone')->label($t('phone'))->tel()->maxLength(40),
                Select::make('customer_group_id')->label($t('group'))->helperText($t('group_help'))
                    ->relationship('customerGroup', 'name', fn (Builder $query) => $query->ordered())
                    ->getOptionLabelFromRecordUsing(fn (CustomerGroup $record) => $record->name)
                    ->placeholder($t('group_default'))
                    ->visible(fn () => CustomerSettings::groupsEnabled()),
            ]),
            Section::make($t('section_blocking'))->columnSpan(2)->columns(2)->collapsible()->schema([
                Toggle::make('is_blocked')->label($t('is_blocked'))->helperText($t('is_blocked_help'))->live(),
                TextInput::make('blocked_reason')->label($t('blocked_reason'))->maxLength(255)
                    ->visible(fn ($get) => (bool) $get('is_blocked')),
            ]),
            CustomFieldsSection::make(CustomField::CUSTOMER)->columnSpan(2),
            Section::make()->columnSpan(1)->schema([
                TextEntry::make('created_at')->label($t('created_at'))->dateTime(),
                TextEntry::make('last_login_at')->label($t('last_login_at'))->dateTime()->placeholder('—'),
                TextEntry::make('billing_address')->label($t('billing_address'))->state(fn (?Customer $record) => $address($record?->billing_address))->extraAttributes(['class' => 'whitespace-pre-line']),
                TextEntry::make('shipping_address')->label($t('shipping_address'))->state(fn (?Customer $record) => $address($record?->shipping_address))->extraAttributes(['class' => 'whitespace-pre-line']),
            ]),
        ]);
    }

    /** Dátum ako „dnes“, „včera“ alebo „7. 12.“ (s rokom, ak nie je tohtoročný). */
    public static function relativeDay(Carbon $date): string
    {
        return match (true) {
            $date->isToday() => __('customers::admin.today'),
            $date->isYesterday() => __('customers::admin.yesterday'),
            default => $date->format('j. n.').($date->year !== now()->year ? ' '.$date->year : ''),
        };
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $key) => __('customers::admin.'.$key);

        return $table
            // Počet objednávok, útrata a posledná objednávka (zrušené objednávky sa nerátajú).
            ->modifyQueryUsing(fn (Builder $query) => $query->with('customerGroup')
                ->withCount(['orders' => fn (Builder $orders) => $orders->counted()])
                ->withSum(['orders' => fn (Builder $orders) => $orders->counted()], 'total')
                ->withMax(['orders' => fn (Builder $orders) => $orders->counted()], 'created_at'))
            ->columns([
                ViewColumn::make('avatar')->label('')->view('filament.tables.initials')->width('1%'),
                TextColumn::make('name')->label($t('customer'))->searchable(['name', 'email', 'phone'])->sortable()->weight('semibold')
                    ->formatStateUsing(fn (?string $state, Customer $record) => new HtmlString(e($state).($record->is_blocked ? ' <span class="admin-chip is-danger">'.e($t('blocked_badge')).'</span>' : '')))
                    ->description(fn (Customer $record) => $record->email),
                TextColumn::make('email')->label($t('email'))->copyable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('phone')->label($t('phone'))->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('customerGroup.name')->label($t('group'))->badge()->color('primary')->placeholder('—')
                    ->visible(fn () => CustomerSettings::groupsEnabled()),
                TextColumn::make('orders_count')->label($t('orders_count'))->sortable()->alignEnd(),
                TextColumn::make('orders_sum_total')->label($t('spent'))->sortable()->alignEnd()->weight('semibold')
                    ->formatStateUsing(fn ($state) => Price::format((int) $state, app(CurrencyContext::class)->current()))
                    ->color(fn ($state) => (int) $state > 0 ? null : 'gray')
                    ->default(0),
                TextColumn::make('orders_max_created_at')->label($t('last_order'))->sortable()->placeholder('—')
                    ->formatStateUsing(fn ($state) => self::relativeDay(Carbon::parse($state))),
                TextColumn::make('created_at')->label($t('registered'))->date()->sortable()->color('gray'),
                TextColumn::make('last_login_at')->label($t('last_login_at'))->since()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->searchPlaceholder($t('search'))
            ->filters([
                SelectFilter::make('customer_group_id')->label($t('group'))
                    ->relationship('customerGroup', 'name')
                    ->getOptionLabelFromRecordUsing(fn (CustomerGroup $record) => $record->name)
                    ->visible(fn () => CustomerSettings::groupsEnabled()),
                TernaryFilter::make('is_blocked')->label($t('is_blocked')),
                TernaryFilter::make('has_orders')->label($t('has_orders'))
                    ->queries(true: fn (Builder $query) => $query->whereHas('orders'), false: fn (Builder $query) => $query->whereDoesntHave('orders')),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading(__('customers::admin.empty'))
            ->emptyStateDescription(__('customers::admin.empty_help'))
            ->emptyStateIcon(Heroicon::OutlinedUsers)
            ->recordActions([EditAction::make()]);
    }

    public static function getRelations(): array
    {
        return [OrdersRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCustomers::route('/'),
            'edit' => EditCustomer::route('/{record}/edit'),
        ];
    }
}
