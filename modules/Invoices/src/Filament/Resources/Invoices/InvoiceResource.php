<?php

namespace Modules\Invoices\Filament\Resources\Invoices;

use App\Filament\AdminGroup;
use App\Filament\Tables\AdminColumns;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\Invoices\Filament\Resources\Invoices\Pages\ListInvoices;
use Modules\Invoices\Models\Invoice;
use Modules\Invoices\SendInvoice;
use Modules\Orders\Filament\Resources\Orders\OrderResource;
use UnitEnum;

class InvoiceResource extends Resource
{
    protected static ?string $model = Invoice::class;

    // Slovenčina a čeština nepíšu názvy veľkými začiatočnými písmenami každého slova.
    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?int $navigationSort = 30;

    protected static ?string $slug = 'invoices';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminGroup::Sales;
    }

    public static function getModelLabel(): string
    {
        return __('invoices::admin.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('invoices::admin.plural');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('invoices.manage') ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $key) => __('invoices::admin.'.$key);

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('order'))
            ->columns([
                // Číslo dokladu a pod ním odberateľ.
                TextColumn::make('number')->label($t('document'))->searchable(query: fn (Builder $query, string $search) => $query
                    ->where('number', 'like', '%'.$search.'%')
                    ->orWhere('customer->name', 'like', '%'.$search.'%')
                    ->orWhere('customer->company', 'like', '%'.$search.'%'))
                    ->fontFamily(FontFamily::Mono)->weight('semibold')
                    ->description(fn (Invoice $record) => ($record->customer['company'] ?? null) ?: ($record->customer['name'] ?? null)),
                TextColumn::make('type')->label($t('type'))->badge(),
                TextColumn::make('order.number')->label($t('order'))->placeholder('—')->color('primary')
                    ->formatStateUsing(fn ($state) => '#'.$state)
                    ->url(fn (Invoice $record) => $record->order_id ? OrderResource::getUrl('view', ['record' => $record->order_id]) : null),
                TextColumn::make('issued_at')->label($t('issued_at'))->sortable()
                    ->formatStateUsing(fn (Invoice $record) => AdminColumns::relativeDay($record->issued_at)),
                TextColumn::make('sent_at')->label($t('sent_at'))->dateTime()->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('total')->label($t('total'))->alignEnd()->weight('semibold')
                    ->color(fn (Invoice $record) => $record->total < 0 ? 'danger' : null)
                    ->formatStateUsing(fn (Invoice $record) => format_price($record->total, $record->currency)),
            ])
            ->defaultSort('id', 'desc')
            ->searchPlaceholder($t('search'))
            ->filters([
                Filter::make('this_month')->label($t('this_month'))->query(fn (Builder $query) => $query->where('issued_at', '>=', now()->startOfMonth())),
            ])
            // Klik na riadok otvorí náhľad dokladu v bočnom paneli.
            ->recordAction('preview')
            ->recordActions([
                ActionGroup::make([
                    Action::make('preview')->label($t('preview'))->icon(Heroicon::OutlinedEye)
                        ->slideOver()->modalWidth(Width::Large)->extraModalWindowAttributes(['class' => 'admin-side-editor'])
                        ->modalHeading(fn (Invoice $record) => $record->type->getLabel().' '.$record->number)
                        ->modalContent(fn (Invoice $record) => view('invoices::filament.preview', ['invoice' => $record]))
                        ->modalSubmitAction(false)->modalCancelAction(false)
                        ->modalFooterActions(fn (Invoice $record) => [
                            SendInvoice::action()->name('previewSend'),
                            Action::make('previewDownload')->label($t('download'))->icon(Heroicon::OutlinedArrowDownTray)
                                ->url(route('invoices.admin', $record), shouldOpenInNewTab: true),
                        ]),
                    Action::make('download')->label($t('download'))->icon(Heroicon::OutlinedArrowDownTray)
                        ->url(fn (Invoice $record) => route('invoices.admin', $record), shouldOpenInNewTab: true),
                    SendInvoice::action(),
                    Action::make('order')->label($t('order'))->icon(Heroicon::OutlinedShoppingBag)->color('gray')
                        ->visible(fn (Invoice $record) => $record->order_id !== null)
                        ->url(fn (Invoice $record) => OrderResource::getUrl('view', ['record' => $record->order_id])),
                ])->icon(Heroicon::EllipsisHorizontal)->color('gray'),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListInvoices::route('/')];
    }

    /** V menu pod položkou „OrderResource“ (zobrazí sa po jej otvorení), aby bolo hlavné menu krátke. */
    public static function getNavigationParentItem(): ?string
    {
        // Ak modul s nadradenou položkou nie je zapnutý alebo prístupný, položka ostane samostatná.
        return class_exists(OrderResource::class) && OrderResource::canAccess() ? OrderResource::getNavigationLabel() : null;
    }
}
