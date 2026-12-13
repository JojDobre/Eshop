<?php

namespace Modules\Customers\Filament\Resources\Customers;

use App\Core\Support\CurrencyContext;
use App\Core\Support\Price;
use App\Filament\AdminGroup;
use App\Filament\Tables\AdminColumns;
use App\Models\CustomerGroup;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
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
use Modules\Customers\Models\Customer;
use Modules\Orders\Filament\Resources\Orders\OrderResource;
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

    /** Počet posledných objednávok v detaile zákazníka. */
    public const RECENT_ORDERS = 5;

    public static function form(Schema $schema): Schema
    {
        $t = fn (string $key) => __('customers::admin.'.$key);
        $onRecord = fn (?Customer $record) => $record !== null;

        return $schema->columns(3)->components([
            View::make('customers::filament.customer-stats')->columnSpanFull()->visible($onRecord),
            Group::make([
                Section::make(fn (?Customer $record) => new HtmlString(e($t('orders')).'<span class="admin-section-count">'.($record?->orders()->count() ?? 0).'</span>'))
                    ->extraAttributes(['class' => 'admin-flush'])
                    ->headerActions([
                        Action::make('allOrders')->label($t('all_orders'))->link()
                            ->url(fn (Customer $record) => OrderResource::getUrl('index', ['search' => $record->email, 'tab' => 'all']))
                            ->visible(fn (Customer $record) => $record->orders()->exists()),
                    ])
                    ->schema([View::make('customers::filament.customer-orders')])
                    ->visible($onRecord),
                Section::make($t('section_details'))->inlineLabel()->extraAttributes(['class' => 'admin-rows'])->schema([
                    TextInput::make('name')->label($t('name'))->required()->markAsRequired(false)->maxLength(120),
                    TextInput::make('email')->label($t('email'))->belowLabel($t('email_help'))->email()->required()->markAsRequired(false)->maxLength(255)
                        ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule) => $rule)
                        ->dehydrateStateUsing(fn (string $state) => Str::lower(trim($state))),
                    TextInput::make('phone')->label($t('phone'))->tel()->maxLength(40)->extraFieldWrapperAttributes(['class' => 'admin-field-half']),
                    // Pod názvom pomoc so zľavou vybranej skupiny („Stály zákazník má 5 %.“ – F-Zakaznik).
                    Select::make('customer_group_id')->label($t('group_short'))->live()
                        ->belowLabel(fn (Get $get) => ($group = CustomerGroup::query()->find($get('customer_group_id'))) && (float) $group->discount_percent > 0
                            ? $t('group_help').' '.__('customers::admin.group_discount', ['group' => $group->name, 'percent' => rtrim(rtrim(number_format((float) $group->discount_percent, 2, ',', ''), '0'), ',')])
                            : $t('group_help'))
                        ->extraFieldWrapperAttributes(['class' => 'admin-field-half'])
                        ->relationship('customerGroup', 'name', fn (Builder $query) => $query->ordered())
                        ->getOptionLabelFromRecordUsing(fn (CustomerGroup $record) => $record->name)
                        ->placeholder($t('group_default'))
                        ->visible(fn () => CustomerSettings::groupsEnabled()),
                ]),
                CustomFieldsSection::make(CustomField::CUSTOMER),
            ])->columnSpan(['lg' => 2]),
            Group::make([
                Section::make($t('contact'))->schema([View::make('customers::filament.customer-contact')])->visible($onRecord),
                Section::make($t('addresses'))->key('addresses')
                    ->headerActions([self::editAddressesAction()])
                    ->schema([View::make('customers::filament.customer-addresses')])
                    ->visible($onRecord),
                Section::make($t('section_account'))->schema([
                    Toggle::make('is_blocked')->label($t('block_purchases'))->helperText($t('is_blocked_help'))->live()
                        ->extraFieldWrapperAttributes(['class' => 'admin-toggle-end']),
                    TextInput::make('blocked_reason')->label($t('blocked_reason'))->maxLength(255)
                        ->visible(fn ($get) => (bool) $get('is_blocked')),
                ]),
            ])->columnSpan(['lg' => 1]),
        ]);
    }

    /**
     * Súhrn pre detail: počet objednávok, útrata, priemer a posledná objednávka.
     * Zrušené objednávky sa nerátajú (rovnako ako v zozname zákazníkov).
     *
     * @return array{count: int, spent: string, average: string|null, last: string|null}
     */
    public static function stats(Customer $customer): array
    {
        $orders = $customer->orders()->counted();
        $count = (clone $orders)->count();
        $sum = (int) (clone $orders)->sum('total');
        $last = (clone $orders)->max('created_at');
        $currency = app(CurrencyContext::class)->current();

        return [
            'count' => $count,
            'spent' => Price::format($sum, $currency),
            'average' => $count > 0 ? Price::format(intdiv($sum, $count), $currency) : null,
            'last' => $last ? AdminColumns::relativeDay(Carbon::parse($last)) : null,
        ];
    }

    /** Úprava fakturačnej a doručovacej adresy v bočnom paneli (rovnaké polia ako v účte zákazníka). */
    private static function editAddressesAction(): Action
    {
        $t = fn (string $key) => __('customers::admin.'.$key);
        $countries = collect(config('eshop.countries'))->mapWithKeys(fn (string $code) => [$code => __('countries.'.$code)])->all();
        $fields = fn (string $prefix, bool $company) => [
            TextInput::make($prefix.'.name')->label($t('name'))->maxLength(120),
            ...($company ? [
                TextInput::make($prefix.'.company')->label($t('address.company'))->maxLength(160),
                Grid::make(3)->schema([
                    TextInput::make($prefix.'.company_id')->label(__('orders::admin.company_id'))->maxLength(32),
                    TextInput::make($prefix.'.tax_id')->label(__('orders::admin.tax_id'))->maxLength(32),
                    TextInput::make($prefix.'.vat_id')->label(__('orders::admin.vat_id'))->maxLength(32),
                ]),
            ] : []),
            TextInput::make($prefix.'.street')->label($t('address.street'))->maxLength(160),
            Grid::make(['default' => 1, 'sm' => 3])->schema([
                TextInput::make($prefix.'.zip')->label($t('address.zip'))->maxLength(16),
                TextInput::make($prefix.'.city')->label($t('address.city'))->maxLength(120)->columnSpan(['sm' => 2]),
            ]),
            Select::make($prefix.'.country')->label($t('address.country'))->options($countries),
        ];
        $clean = fn (?array $values) => array_filter(array_map(fn ($value) => is_string($value) ? trim($value) : $value, $values ?? []), fn ($value) => filled($value));

        return Action::make('editAddresses')->label(__('filament-actions::edit.single.label'))->link()
            ->modalHeading($t('addresses'))->modalSubmitActionLabel(__('filament-actions::edit.single.modal.actions.save.label'))
            ->slideOver()->modalWidth(Width::Large)->extraModalWindowAttributes(['class' => 'admin-side-editor'])
            ->fillForm(fn (Customer $record) => [
                'billing_address' => $record->billing_address ?? [],
                'shipping_address' => $record->shipping_address ?? [],
            ])
            ->schema([
                Fieldset::make($t('billing_address'))->columns(1)->schema($fields('billing_address', true)),
                Fieldset::make($t('shipping_address'))->columns(1)->schema($fields('shipping_address', false)),
            ])
            ->action(function (array $data, Customer $record) use ($clean): void {
                $record->update([
                    'billing_address' => $clean($data['billing_address'] ?? []),
                    'shipping_address' => $clean($data['shipping_address'] ?? []),
                ]);
                Notification::make()->success()->title(__('filament-actions::edit.single.notifications.saved.title'))->send();
            });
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
                // Okrúhly avatar s iniciálami, meno a pod ním e-mail; na tablete skupina, ak ju má (F-Zakaznici, F-T-Zakaznici).
                TextColumn::make('name')->label($t('customer'))->searchable(['name', 'email', 'phone'])->sortable()
                    ->formatStateUsing(function (?string $state, Customer $record) use ($t) {
                        $group = CustomerSettings::groupsEnabled() ? $record->customerGroup?->name : null;
                        $meta = filled($group)
                            ? '<span class="admin-tablet-hidden">'.e($record->email).'</span><span class="admin-tablet-only">'.e($group).'</span>'
                            : e($record->email);

                        return new HtmlString('<span class="admin-person">'.self::avatarHtml($record)
                            .'<span class="admin-person-text"><span class="admin-person-name">'.e($state)
                            .($record->is_blocked ? ' <span class="admin-chip is-danger">'.e($t('blocked_badge')).'</span>' : '').'</span>'
                            .'<span class="admin-person-meta">'.$meta.'</span></span></span>');
                    })
                    ->extraCellAttributes(['data-mobile' => 'hidden']),
                TextColumn::make('email')->label($t('email'))->copyable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('phone')->label($t('phone'))->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('customerGroup.name')->label($t('group_short'))->placeholder('—')
                    ->formatStateUsing(fn (?string $state, Customer $record) => new HtmlString('<span class="admin-pill is-'.self::groupTone($record).'">'.e($state).'</span>'))
                    ->extraCellAttributes(['class' => 'admin-customer-group', 'data-mobile' => 'hidden'])->width('9rem')
                    ->visible(fn () => CustomerSettings::groupsEnabled()),
                TextColumn::make('orders_count')->label($t('orders_count'))->sortable()->alignEnd()->width('6.875rem')->extraCellAttributes(['data-mobile' => 'hidden']),
                TextColumn::make('orders_sum_total')->label($t('spent'))->sortable()->alignEnd()->weight('semibold')
                    ->formatStateUsing(fn ($state) => Price::format((int) $state, app(CurrencyContext::class)->current()))
                    ->color(fn ($state) => (int) $state > 0 ? null : 'gray')
                    ->default(0)->width('7.75rem')->extraCellAttributes(['data-mobile' => 'hidden']),
                TextColumn::make('orders_max_created_at')->label($t('last_order'))->sortable()->placeholder('—')
                    ->formatStateUsing(fn ($state) => AdminColumns::relativeDay(Carbon::parse($state)))
                    ->extraCellAttributes(['class' => 'admin-customer-wide', 'data-mobile' => 'hidden'])->width('8.375rem'),
                TextColumn::make('created_at')->label($t('registered'))->date('j. n. Y')->sortable()->color('gray')->width('7.125rem')
                    ->extraCellAttributes(['class' => 'admin-customer-wide', 'data-mobile' => 'hidden']),
                TextColumn::make('last_login_at')->label($t('last_login_at'))->since()->sortable()->toggleable(isToggledHiddenByDefault: true),
                // Telefón: avatar, meno, počet objednávok · útrata · skupina (F-M-Zakaznici).
                AdminColumns::mobileRow(
                    tile: fn (Customer $record) => [...self::tone($record), 'text' => AdminColumns::initials((string) $record->name)],
                    title: fn (Customer $record) => $record->name,
                    meta: fn (Customer $record) => (int) $record->orders_count === 0 ? $t('no_orders_yet') : collect([
                        trans_choice('customers::admin.orders_count_short', (int) $record->orders_count, ['count' => (int) $record->orders_count]),
                        Price::format((int) $record->orders_sum_total, app(CurrencyContext::class)->current()),
                        CustomerSettings::groupsEnabled() ? $record->customerGroup?->name : null,
                    ])->filter()->implode(' · '),
                    badge: fn (Customer $record) => $record->is_blocked ? ['text' => $t('blocked_badge'), 'tone' => 'danger'] : null,
                )->extraCellAttributes(['class' => 'admin-mrow-cell admin-mrow-round', 'data-mobile' => 'primary']),
            ])
            ->extraAttributes(['class' => 'admin-customers-table'])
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
            ->recordActions([]);
    }

    /** Farba avatara podľa mena (rovnaká paleta ako dlaždice v zoznamoch). */
    private static function tone(Customer $record): array
    {
        return AdminColumns::paletteTone(crc32((string) $record->name) % 6);
    }

    private static function avatarHtml(Customer $record): string
    {
        $tone = self::tone($record);

        return '<span class="admin-avatar-round" style="background:'.$tone['bg'].';color:'.$tone['fg'].'">'
            .e(AdminColumns::initials((string) $record->name)).'</span>';
    }

    /** Farba štítka skupiny podľa poradia skupiny. */
    private static function groupTone(Customer $record): string
    {
        return ['success', 'primary', 'info', 'warning'][((int) $record->customerGroup?->position) % 4];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCustomers::route('/'),
            'edit' => EditCustomer::route('/{record}/edit'),
        ];
    }
}
