<?php

namespace Modules\Marketing\Filament\Resources\Subscribers;

use App\Filament\AdminGroup;
use App\Filament\Tables\AdminColumns;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\HtmlString;
use Modules\Customers\Filament\Resources\Customers\CustomerResource;
use Modules\Marketing\Filament\Resources\Subscribers\Pages\ManageSubscribers;
use Modules\Marketing\Models\Subscriber;
use Modules\Marketing\Newsletter\Newsletter;
use UnitEnum;

class SubscriberResource extends Resource
{
    protected static ?string $model = Subscriber::class;

    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelopeOpen;

    protected static ?int $navigationSort = 40;

    protected static ?string $slug = 'newsletter-subscribers';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminGroup::Sales;
    }

    public static function getModelLabel(): string
    {
        return __('marketing::admin.subscribers.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('marketing::admin.subscribers.plural');
    }

    public static function canAccess(): bool
    {
        return Newsletter::enabled() && (auth()->user()?->can('marketing.manage') ?? false);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $key) => __('marketing::admin.subscribers.'.$key);
        $statuses = collect([Subscriber::PENDING, Subscriber::SUBSCRIBED, Subscriber::UNSUBSCRIBED])->mapWithKeys(fn ($status) => [$status => $t('statuses.'.$status)])->all();

        return $table
            ->columns([
                // Tablet: meno a zdroj pod e-mailom namiesto samostatných stĺpcov (F-T-Newsletter).
                TextColumn::make('email')->label($t('email'))->searchable()->copyable()->weight('medium')
                    ->description(fn (Subscriber $record) => collect([$record->name ?: $t('no_name'), self::sourceLabel($record->source)])->filter()->implode(' · '))
                    ->extraCellAttributes(['class' => 'admin-subscriber-email']),
                TextColumn::make('name')->label($t('name'))->searchable()->placeholder('—'),
                TextColumn::make('status')->label($t('status'))
                    ->formatStateUsing(fn (string $state) => new HtmlString('<span class="admin-pill admin-pill-dot is-'.self::statusTone($state).'">'.e($statuses[$state] ?? $state).'</span>')),
                TextColumn::make('source')->label($t('source'))->formatStateUsing(fn (?string $state) => self::sourceLabel($state) ?? '—')->placeholder('—'),
                TextColumn::make('confirmed_at')->label($t('confirmed_at'))->placeholder('—')->sortable()
                    ->formatStateUsing(fn ($state) => $state ? AdminColumns::relativeDay($state).($state->isToday() || $state->isYesterday() ? ' '.$state->format('H:i') : '') : null),
                TextColumn::make('synced_at')->label($t('synced_at'))->since()->placeholder('—')->color('gray'),
                // Telefón: iniciály, e-mail, stav a zdroj (F-M-Newsletter).
                AdminColumns::mobileRow(
                    tile: fn (Subscriber $record) => ['bg' => '#eef2ff', 'fg' => '#4f46e5',
                        'text' => filled($record->name)
                            ? collect(preg_split('/\s+/', trim((string) $record->name)))->take(2)->map(fn (string $word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('')
                            : mb_strtoupper(mb_substr($record->email, 0, 1))],
                    title: fn (Subscriber $record) => $record->email,
                    meta: fn (Subscriber $record) => collect([$statuses[$record->status] ?? $record->status, self::sourceLabel($record->source)])->filter()->implode(' · '),
                ),
            ])
            ->searchPlaceholder($t('search'))
            ->filters([SelectFilter::make('status')->label($t('status'))->options($statuses)])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                ActionGroup::make([
                    Action::make('unsubscribe')->label($t('unsubscribe'))->icon(Heroicon::OutlinedNoSymbol)->color('gray')->requiresConfirmation()
                        ->visible(fn (Subscriber $record) => $record->status !== Subscriber::UNSUBSCRIBED)
                        ->action(fn (Subscriber $record) => app(Newsletter::class)->unsubscribe($record)),
                    DeleteAction::make(),
                ])->icon(Heroicon::EllipsisHorizontal)->color('gray'),
            ])
            ->toolbarActions([
                BulkAction::make('sync')->label($t('sync'))->icon(Heroicon::OutlinedArrowPath)->color('gray')
                    ->action(fn (Collection $records) => $records->each(fn (Subscriber $record) => app(Newsletter::class)->sync($record))),
                DeleteBulkAction::make(),
            ]);
    }

    /** Názov zdroja prihlásenia (formulár, pokladňa, import) alebo pôvodná hodnota. */
    public static function sourceLabel(?string $source): ?string
    {
        if (blank($source)) {
            return null;
        }

        return trans()->has('marketing::admin.subscribers.sources.'.$source) ? __('marketing::admin.subscribers.sources.'.$source) : $source;
    }

    /** Farba štítka stavu odberateľa. */
    public static function statusTone(string $status): string
    {
        return match ($status) {
            Subscriber::SUBSCRIBED => 'success',
            Subscriber::UNSUBSCRIBED => 'gray',
            default => 'warning',
        };
    }

    public static function getPages(): array
    {
        return ['index' => ManageSubscribers::route('/')];
    }

    /** V menu pod položkou „CustomerResource“ (zobrazí sa po jej otvorení), aby bolo hlavné menu krátke. */
    public static function getNavigationParentItem(): ?string
    {
        // Ak modul s nadradenou položkou nie je zapnutý alebo prístupný, položka ostane samostatná.
        return class_exists(CustomerResource::class) && CustomerResource::canAccess() ? CustomerResource::getNavigationLabel() : null;
    }
}
