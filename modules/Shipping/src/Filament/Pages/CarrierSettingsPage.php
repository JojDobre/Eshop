<?php

namespace Modules\Shipping\Filament\Pages;

use App\Filament\Pages\Settings\BaseSettingsPage;
use App\Filament\Settings\SettingsSection;
use App\Filament\Settings\SettingsStatus;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Modules\Shipping\Carriers\CarrierRegistry;
use Modules\Shipping\Carriers\ShippingCarrier;
use Modules\Shipping\Models\PickupPoint;
use Throwable;

/**
 * Nastavenia kuriéra: prístupové údaje, tlačidlo „Otestovať spojenie“ a aktualizácia výdajných miest.
 */
abstract class CarrierSettingsPage extends BaseSettingsPage
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    abstract protected static function carrierKey(): string;

    public static function getNavigationLabel(): string
    {
        return self::carrier()?->label() ?? static::carrierKey();
    }

    public function getTitle(): string
    {
        return static::getNavigationLabel();
    }

    /**
     * Stránka nastavení daného kuriéra, ak je jeho modul zapnutý.
     *
     * @return class-string<CarrierSettingsPage>|null
     */
    public static function forCarrier(?string $key): ?string
    {
        if (blank($key)) {
            return null;
        }

        foreach (Filament::getCurrentOrDefaultPanel()->getPages() as $page) {
            if (is_subclass_of($page, self::class) && ! (new \ReflectionClass($page))->isAbstract() && $page::carrierKey() === $key) {
                return $page;
            }
        }

        return null;
    }

    protected static function carrier(): ?ShippingCarrier
    {
        return app(CarrierRegistry::class)->find(static::carrierKey());
    }

    protected function getHeaderActions(): array
    {
        $t = fn (string $key, array $replace = []) => __('shipping::admin.carriers.'.$key, $replace);

        return [
            Action::make('test')->label($t('test'))->icon(Heroicon::OutlinedSignal)->color('gray')
                ->action(function () use ($t): void {
                    try {
                        self::carrier()?->testConnection();
                        Notification::make()->success()->title($t('test_ok'))->send();
                    } catch (Throwable $e) {
                        Notification::make()->danger()->title($t('test_failed'))->body($e->getMessage())->persistent()->send();
                    }
                }),
            Action::make('sync')->label($t('sync'))->icon(Heroicon::OutlinedArrowPath)->color('gray')
                ->visible(fn () => static::hasPickupPointList())
                ->action(function () use ($t): void {
                    try {
                        $count = (int) self::carrier()?->syncPickupPoints();
                        Notification::make()->success()->title($t('synced', ['count' => $count]))->send();
                    } catch (Throwable $e) {
                        Notification::make()->danger()->title($t('test_failed'))->body($e->getMessage())->persistent()->send();
                    }
                }),
        ];
    }

    /** Používa kuriér zoznam výdajných miest v obchode? */
    protected static function hasPickupPointList(): bool
    {
        return false;
    }

    /** Počet uložených výdajných miest (na zobrazenie v nastaveniach). */
    protected static function pickupPointCount(): int
    {
        return PickupPoint::query()->where('carrier', static::carrierKey())->where('is_active', true)->count();
    }

    public static function settingsSection(): SettingsSection
    {
        return SettingsSection::Integrations;
    }

    protected static function settingsLangKey(): string
    {
        return 'shipping::admin.settings_tiles.carrier';
    }

    public static function settingsStatus(): ?SettingsStatus
    {
        return static::carrier()?->isConfigured() ? SettingsStatus::ok(__('admin.settings_hub.status.connected')) : SettingsStatus::off(__('admin.settings_hub.status.not_connected'));
    }
}
