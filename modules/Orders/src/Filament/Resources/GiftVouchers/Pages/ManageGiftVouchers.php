<?php

namespace Modules\Orders\Filament\Resources\GiftVouchers\Pages;

use App\Core\Support\CurrencyContext;
use App\Core\Support\Price;
use App\Filament\Settings\SettingsLinkAction;
use App\Filament\Tables\HasListSort;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;
use Modules\Orders\Filament\Pages\ManageGiftVoucherSettings;
use Modules\Orders\Filament\Resources\GiftVouchers\GiftVoucherResource;
use Modules\Orders\GiftVouchers;
use Modules\Orders\Models\GiftVoucher;

class ManageGiftVouchers extends ManageRecords
{
    use HasListSort;

    protected static string $resource = GiftVoucherResource::class;

    /** Triedenie tlačidlom v lište tabuľky (F-Poukazky: „Najnovšie“). */
    public static function listSorts(): array
    {
        return [
            'newest' => ['label' => __('admin.list.sort.newest'), 'column' => 'created_at', 'direction' => 'desc'],
            'oldest' => ['label' => __('admin.list.sort.oldest'), 'column' => 'created_at', 'direction' => 'asc'],
            'balance' => ['label' => __('orders::admin.vouchers.sort_balance'), 'column' => 'balance', 'direction' => 'desc'],
            'expiry' => ['label' => __('orders::admin.vouchers.sort_expiry'), 'column' => 'expires_at', 'direction' => 'asc'],
        ];
    }

    /** Prehľad: počet platných poukážok a nevyčerpaný zostatok v predvolenej mene. */
    /** Na mobile kratší nadpis „Poukážky“ (F-M-Poukazky). */
    public function getHeading(): string|Htmlable
    {
        return new HtmlString('<span class="admin-mobile-hidden">'.e(__('orders::admin.vouchers.plural')).'</span>'
            .'<span class="admin-mobile-only">'.e(__('orders::admin.vouchers.plural_short')).'</span>');
    }

    public function getPageClasses(): array
    {
        return [...parent::getPageClasses(), 'admin-mhead-top'];
    }

    /** Na mobile nad nadpisom iba nevyčerpaný zostatok spolu. */
    public function getSubheading(): string|Htmlable|null
    {
        $currency = app(CurrencyContext::class)->current();
        $valid = self::tabQueries()['balance'](GiftVoucher::query());
        $count = (clone $valid)->count();

        $balance = Price::format((int) (clone $valid)->where('currency', $currency)->sum('balance'), $currency);
        $wide = trans_choice('orders::admin.vouchers.summary_valid', $count, ['count' => $count])
            .' · '.__('orders::admin.vouchers.summary_balance', ['amount' => $balance]);

        return new HtmlString('<span class="admin-mobile-hidden">'.e($wide).'</span>'
            .'<span class="admin-mobile-only">'.e(__('orders::admin.vouchers.summary_balance_mobile', ['amount' => $balance])).'</span>');
    }

    /** @return array<string, Tab> */
    public function getTabs(): array
    {
        $tabs = [];

        foreach (self::tabQueries() as $key => $query) {
            $tab = Tab::make(__('orders::admin.vouchers.tabs.'.$key))
                ->badge(($query ? $query(GiftVoucher::query()) : GiftVoucher::query())->count());
            $tabs[$key] = $query ? $tab->modifyQueryUsing($query) : $tab;
        }

        return $tabs;
    }

    /** @return array<string, (Closure(Builder): Builder)|null> */
    private static function tabQueries(): array
    {
        $notExpired = fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now());

        return [
            'balance' => fn (Builder $query) => $query->where('is_active', true)->where('balance', '>', 0)->where($notExpired),
            'used' => fn (Builder $query) => $query->where('balance', '<=', 0),
            'expired' => fn (Builder $query) => $query->where('balance', '>', 0)->where('expires_at', '<=', now()),
            'all' => null,
        ];
    }

    /** Údaje formulára „Vytvoriť poukážku“ v stálom bočnom paneli. */
    public ?array $issueData = [];

    /** Na užšej obrazovke je panel skrytý, kým ho tlačidlo neotvorí. */
    public bool $issueOpen = false;

    public function mount(): void
    {
        parent::mount();

        $this->fillIssueForm();
    }

    protected function getHeaderActions(): array
    {
        return [
            SettingsLinkAction::make(ManageGiftVoucherSettings::class),
            Action::make('openIssue')->label(__('orders::admin.vouchers.issue'))->icon(Heroicon::Plus)
                ->action(fn () => $this->issueOpen = true),
        ];
    }

    public function issueForm(Schema $schema): Schema
    {
        $currency = app(CurrencyContext::class)->current();
        $presets = collect([20, 30, 50, 100])->mapWithKeys(fn (int $value) => [(string) $value => preg_replace('/[,.]00(?=\D|$)/', '', Price::format($value * 100, $currency))])->all();

        return $schema->components([
            View::make('orders::filament.voucher-preview'),
            // Rýchly výber hodnoty, vlastnú sumu možno zadať do poľa pod ním.
            ToggleButtons::make('preset')->label(__('orders::admin.vouchers.amount'))->grouped()->options($presets)
                ->dehydrated(false)->live()
                ->afterStateUpdated(fn (?string $state, Set $set) => filled($state) ? $set('amount', $state) : null),
            ...GiftVoucherResource::issueFields(),
        ])->statePath('issueData');
    }

    /** Prázdny formulár s predvolenými hodnotami a predvolenou hodnotou poukážky 50. */
    private function fillIssueForm(): void
    {
        $this->issueForm->fill();
        $this->issueData = [...($this->issueData ?? []), 'preset' => '50', 'amount' => '50'];
    }

    /** Vytvorí poukážku z panelu (a pošle ju e-mailom, ak je to zapnuté). */
    public function issue(): void
    {
        $data = $this->issueForm->getState();
        $vouchers = app(GiftVouchers::class);
        $voucher = $vouchers->create((int) $data['amount'], $data['currency'], email: ($data['recipient_email'] ?? null) ?: null, note: ($data['note'] ?? null) ?: null,
            expiresAt: filled($data['expires_at'] ?? null) ? Carbon::parse($data['expires_at']) : false);

        if (! empty($data['send']) && filled($data['recipient_email'] ?? null)) {
            $vouchers->send([$voucher], $data['recipient_email'], null);
        }

        Notification::make()->success()->title(__('orders::admin.vouchers.issued', ['code' => $voucher->formattedCode()]))->persistent()->send();
        $this->fillIssueForm();
        $this->issueOpen = false;
    }

    /** Tabuľka vľavo, stály panel na vytvorenie poukážky vpravo (ako v návrhu). */
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Group::make([
                Group::make([
                    $this->getTabsContentComponent(),
                    RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_BEFORE),
                    EmbeddedTable::make(),
                    RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_AFTER),
                ])->extraAttributes(['class' => 'admin-panel-main']),
                View::make('filament.form-side-panel')->viewData([
                    'form' => 'issueForm',
                    'submit' => 'issue',
                    'heading' => __('orders::admin.vouchers.issue'),
                    'open' => 'issueOpen',
                ]),
            ])->extraAttributes(['class' => 'admin-panel-layout', 'data-compact-width' => '480']),
        ]);
    }
}
