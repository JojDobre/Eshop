<?php

namespace App\Filament\Widgets;

use App\Core\Eshop;
use App\Core\Updates\UpdateChecker;
use App\Filament\Pages\System\Updates;
use App\Filament\Shell\AdminShell;
use Filament\Widgets\Widget;

/**
 * Karta „Obchod“ na nástenke: čo ešte čaká (správy, hodnotenia, reklamácie… podľa zapnutých modulov)
 * a verzia systému so stavom aktualizácií.
 */
class ShopStatus extends Widget
{
    protected static ?int $sort = 5;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = ['default' => 'full', 'lg' => 5];

    protected string $view = 'filament.widgets.shop-status';

    /** Objednávky majú vlastnú kartu, tu sa neopakujú. */
    private const SKIP = ['orders', 'system/updates'];

    /**
     * @return list<array{label: string, value: string, note: ?string, url: ?string, tone: string}>
     */
    public function tiles(): array
    {
        $tiles = [];

        foreach (AdminShell::attention() as $item) {
            $key = trim((string) parse_url($item['url'], PHP_URL_PATH), '/');

            if (collect(self::SKIP)->contains(fn (string $skip): bool => str_ends_with($key, $skip))) {
                continue;
            }

            $tiles[] = ['label' => $item['label'], 'value' => $item['badge'], 'note' => __('admin.dashboard.waiting'), 'url' => $item['url'], 'tone' => 'warning'];
        }

        $tiles = array_slice($tiles, 0, 3);

        $available = rescue(fn () => app(UpdateChecker::class)->cachedAvailable(), null, false);
        $tiles[] = [
            'label' => __('admin.dashboard.version'),
            'value' => Eshop::VERSION,
            'note' => $available ? __('admin.dashboard.update_available', ['version' => $available['version'] ?? '']) : __('admin.dashboard.up_to_date'),
            'url' => Updates::canAccess() ? Updates::getUrl() : null,
            'tone' => $available ? 'success' : 'muted',
        ];

        return $tiles;
    }
}
