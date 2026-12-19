<?php

namespace Modules\Marketing\Filament\Resources\Subscribers\Pages;

use App\Filament\Concerns\HasStatusTabs;
use App\Filament\Settings\SettingsLinkAction;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Modules\Marketing\Filament\Pages\ManageMarketingSettings;
use Modules\Marketing\Filament\Resources\Subscribers\SubscriberResource;
use Modules\Marketing\MarketingSettings;
use Modules\Marketing\Models\Subscriber;
use Modules\Marketing\Newsletter\Newsletter;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ManageSubscribers extends ManageRecords
{
    use HasStatusTabs;

    protected static string $resource = SubscriberResource::class;

    protected function getHeaderActions(): array
    {
        $t = fn (string $key, array $replace = []) => __('marketing::admin.subscribers.'.$key, $replace);

        return [
            SettingsLinkAction::make(ManageMarketingSettings::class)->extraAttributes(['class' => 'admin-icon-tablet']),
            // Export prihlásených odberateľov do CSV (UTF-8 s BOM pre Excel).
            Action::make('export')->label($t('export'))->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
                ->tooltip($t('export'))->extraAttributes(['class' => 'admin-icon-tablet'])
                ->action(fn (): StreamedResponse => response()->streamDownload(function (): void {
                    $out = fopen('php://output', 'w');
                    fwrite($out, "\xEF\xBB\xBF");
                    fputcsv($out, ['email', 'name', 'locale', 'source', 'confirmed_at'], ';');

                    Subscriber::query()->subscribed()->orderBy('id')->each(function (Subscriber $subscriber) use ($out): void {
                        fputcsv($out, [$subscriber->email, $subscriber->name, $subscriber->locale, $subscriber->source, $subscriber->confirmed_at?->toDateTimeString()], ';');
                    });

                    fclose($out);
                }, 'newsletter-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8'])),
            Action::make('sync_all')->label($t('sync_all'))->icon(Heroicon::OutlinedArrowPath)
                ->visible(fn () => app(Newsletter::class)->provider() !== null)
                ->requiresConfirmation()
                ->action(function () use ($t): void {
                    $newsletter = app(Newsletter::class);
                    $count = 0;

                    try {
                        Subscriber::query()->whereIn('status', [Subscriber::SUBSCRIBED, Subscriber::UNSUBSCRIBED])->orderBy('id')
                            ->each(function (Subscriber $subscriber) use ($newsletter, &$count): void {
                                $count += $newsletter->sync($subscriber, throw: true) ? 1 : 0;
                            });
                        Notification::make()->success()->title($t('synced', ['count' => $count]))->send();
                    } catch (Throwable $e) {
                        Notification::make()->danger()->title($t('sync_failed'))->body($e->getMessage())->persistent()->send();
                    }
                }),
        ];
    }

    /** Kratší nadpis: tablet „Odberatelia“, telefón „Newsletter“ (F-T-Newsletter, F-M-Newsletter). */
    public function getHeading(): string|Htmlable
    {
        $t = fn (string $key) => e(__('marketing::admin.subscribers.'.$key));

        return new HtmlString('<span class="admin-mobile-hidden admin-tablet-hidden">'.e(parent::getHeading()).'</span>'
            .'<span class="admin-tablet-only">'.$t('heading_tablet').'</span><span class="admin-mobile-only">'.$t('heading_mobile').'</span>');
    }

    /** Podnadpis: počet prihlásených a kedy sa naposledy odosielalo do služby. */
    public function getSubheading(): ?string
    {
        $subscribed = Subscriber::query()->subscribed()->count();
        $synced = Subscriber::query()->max('synced_at');

        return collect([
            trans_choice('marketing::admin.subscribers.summary', $subscribed, ['count' => $subscribed]),
            $synced ? __('marketing::admin.subscribers.last_sync', ['time' => Carbon::parse($synced)->diffForHumans()]) : null,
        ])->filter()->implode(' · ');
    }

    /** Súhrnné karty nad záložkami. */
    public function content(Schema $schema): Schema
    {
        return parent::content($schema)->components([
            View::make('marketing::filament.subscriber-stats')->viewData(['stats' => $this->stats()]),
            ...parent::content($schema)->getComponents(),
        ]);
    }

    /** @return list<array{label: string, value: string, note: ?string, tone: ?string}> */
    private function stats(): array
    {
        $t = fn (string $key, array $replace = []) => __('marketing::admin.subscribers.'.$key, $replace);
        $since = now()->subDays(30);
        $newsletter = app(Newsletter::class);
        $provider = MarketingSettings::get('newsletter_provider');
        $synced = Subscriber::query()->max('synced_at');
        $new = Subscriber::query()->subscribed()->where('confirmed_at', '>=', $since)->count();
        $left = Subscriber::query()->where('status', Subscriber::UNSUBSCRIBED)->where('updated_at', '>=', $since)->count();

        return [
            ['label' => $t('statuses_plural.subscribed'), 'value' => Number::format(Subscriber::query()->subscribed()->count()),
                'note' => $new > 0 ? $t('last_30_up', ['count' => $new]) : null, 'tone' => 'success'],
            ['label' => $t('statuses_plural.pending'), 'value' => Number::format(Subscriber::query()->where('status', Subscriber::PENDING)->count()),
                'note' => $t('pending_note'), 'tone' => 'warning'],
            ['label' => $t('statuses_plural.unsubscribed'), 'value' => Number::format(Subscriber::query()->where('status', Subscriber::UNSUBSCRIBED)->count()),
                'note' => $t('last_30', ['count' => $left]), 'tone' => null],
            ['label' => $provider && $provider !== 'none' ? $t('service', ['name' => Str::ucfirst((string) $provider)]) : $t('service_none'),
                'value' => $t($newsletter->provider() !== null ? 'connected' : 'not_connected'),
                'note' => $synced ? $t('last_sync', ['time' => Carbon::parse($synced)->diffForHumans()]) : null, 'tone' => null],
        ];
    }

    protected function statusTabs(): array
    {
        return self::columnTabs('status', [Subscriber::SUBSCRIBED, Subscriber::PENDING, Subscriber::UNSUBSCRIBED], fn (string $status) => __('marketing::admin.subscribers.statuses_plural.'.$status));
    }
}
