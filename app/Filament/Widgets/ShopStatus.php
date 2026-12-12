<?php

namespace App\Filament\Widgets;

use App\Core\Eshop;
use App\Core\Updates\UpdateChecker;
use App\Filament\Pages\System\Updates;
use App\Filament\Shell\AdminShell;
use Filament\Widgets\Widget;
use Illuminate\Support\Number;
use Modules\Forms\Filament\Resources\Submissions\FormSubmissionResource;
use Modules\Forms\Models\FormSubmission;
use Modules\Orders\Models\Order;
use Modules\Storefront\Visits\VisitCounter;

/**
 * Karta „Obchod“ na nástenke podľa návrhu: návštevy dnes, konverzia, nové správy a verzia systému.
 * Ak niektorý modul chýba, miesto doplní to, čo čaká na vybavenie (hodnotenia, reklamácie…).
 */
class ShopStatus extends Widget
{
    protected static ?int $sort = 5;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = ['default' => 'full', 'lg' => 5];

    protected string $view = 'filament.widgets.shop-status';

    /** Objednávky majú vlastnú kartu a správy vlastnú dlaždicu, tu sa neopakujú. */
    private const SKIP = ['orders', 'form-submissions', 'system/updates'];

    /**
     * @return list<array{label: string, value: string, note: ?string, url: ?string, tone: string}>
     */
    public function tiles(): array
    {
        $tiles = [];

        if (class_exists(VisitCounter::class) && app()->bound(VisitCounter::class)) {
            $visits = rescue(fn () => app(VisitCounter::class)->count(), 0, false);
            $tiles[] = $this->tile(__('admin.dashboard.visits_today'), Number::format($visits, locale: app()->getLocale()));

            if (class_exists(Order::class)) {
                $orders = rescue(fn () => Order::query()->counted()->whereDate('created_at', today())->count(), 0, false);
                $rate = $visits > 0 ? min(100, $orders / $visits * 100) : 0;
                $tiles[] = $this->tile(__('admin.dashboard.conversion'), Number::format($rate, precision: 1, locale: app()->getLocale()).' %');
            }
        }

        if (class_exists(FormSubmissionResource::class) && FormSubmissionResource::canAccess()) {
            $unread = FormSubmission::query()->unread()->count();
            $tiles[] = $this->tile(__('admin.dashboard.new_messages'), trans_choice('admin.dashboard.unread_count', $unread, ['count' => $unread]), FormSubmissionResource::getUrl('index'));
        }

        // Voľné miesta doplní to, čo čaká na vybavenie v ďalších moduloch.
        foreach (AdminShell::attention() as $item) {
            if (count($tiles) >= 3) {
                break;
            }

            $key = trim((string) parse_url($item['url'], PHP_URL_PATH), '/');

            if (collect(self::SKIP)->contains(fn (string $skip): bool => str_ends_with($key, $skip))) {
                continue;
            }

            $tiles[] = [...$this->tile($item['label'], $item['badge'], $item['url']), 'note' => __('admin.dashboard.waiting'), 'tone' => 'warning'];
        }

        $available = rescue(fn () => app(UpdateChecker::class)->cachedAvailable(), null, false);
        $state = $available ? __('admin.dashboard.update_available', ['version' => $available['version'] ?? '']) : __('admin.dashboard.up_to_date');
        $tiles[] = $this->tile(
            __('admin.dashboard.version'),
            __('admin.dashboard.version_value', ['version' => Eshop::VERSION, 'state' => $state]),
            Updates::canAccess() ? Updates::getUrl() : null,
        );

        return array_slice($tiles, 0, 4);
    }

    /**
     * @return array{label: string, value: string, note: ?string, url: ?string, tone: string}
     */
    private function tile(string $label, string $value, ?string $url = null): array
    {
        return ['label' => $label, 'value' => $value, 'note' => null, 'url' => $url, 'tone' => 'muted'];
    }
}
