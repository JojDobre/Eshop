<?php

namespace Modules\Orders\Filament\Resources\GiftVouchers\Pages;

use App\Core\Support\CurrencyContext;
use App\Core\Support\Price;
use App\Filament\Settings\SettingsLinkAction;
use Closure;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Modules\Orders\Filament\Pages\ManageGiftVoucherSettings;
use Modules\Orders\Filament\Resources\GiftVouchers\GiftVoucherResource;
use Modules\Orders\GiftVouchers;
use Modules\Orders\Models\GiftVoucher;

class ManageGiftVouchers extends ManageRecords
{
    protected static string $resource = GiftVoucherResource::class;

    /** Prehľad: počet platných poukážok a nevyčerpaný zostatok v predvolenej mene. */
    public function getSubheading(): ?string
    {
        $currency = app(CurrencyContext::class)->current();
        $valid = self::tabQueries()['balance'](GiftVoucher::query());

        return collect([
            __('orders::admin.vouchers.summary_valid', ['count' => (clone $valid)->count()]),
            __('orders::admin.vouchers.summary_balance', ['amount' => Price::format((int) (clone $valid)->where('currency', $currency)->sum('balance'), $currency)]),
        ])->implode(' · ');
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

    protected function getHeaderActions(): array
    {
        $t = fn (string $key, array $replace = []) => __('orders::admin.vouchers.'.$key, $replace);

        return [
            SettingsLinkAction::make(ManageGiftVoucherSettings::class),
            Action::make('issue')->label($t('issue'))->icon(Heroicon::OutlinedPlus)
                ->schema(GiftVoucherResource::issueFields())
                // Bočný editor ako pri ostatných záznamoch.
                ->slideOver()->modalWidth(Width::Large)->extraModalWindowAttributes(['class' => 'admin-side-editor'])
                ->action(function (array $data) use ($t): void {
                    $vouchers = app(GiftVouchers::class);
                    $voucher = $vouchers->create((int) $data['amount'], $data['currency'], email: $data['recipient_email'] ?: null, note: $data['note'] ?: null);

                    if (! empty($data['send']) && filled($data['recipient_email'])) {
                        $vouchers->send([$voucher], $data['recipient_email'], null);
                    }

                    Notification::make()->success()->title($t('issued', ['code' => $voucher->formattedCode()]))->persistent()->send();
                }),
        ];
    }
}
