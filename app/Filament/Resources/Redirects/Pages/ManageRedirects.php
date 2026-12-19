<?php

namespace App\Filament\Resources\Redirects\Pages;

use App\Filament\Concerns\HasSidePanel;
use App\Filament\Resources\Redirects\RedirectResource;
use App\Filament\Settings\SettingsSubNavigation;
use App\Filament\Tables\HasListSort;
use App\Models\Redirect;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Number;

class ManageRedirects extends ManageRecords
{
    use HasListSort;
    use HasSidePanel;
    use SettingsSubNavigation;

    protected static string $resource = RedirectResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->panelCreateAction()];
    }

    /** Podnadpis: počet presmerovaní, čo robia a koľkokrát sa použili. */
    public function getSubheading(): string|Htmlable|null
    {
        $count = Redirect::query()->count();
        $hits = (int) Redirect::query()->sum('hits');
        $automatic = Redirect::query()->where('is_automatic', true)->count();

        // Počítač: vysvetlenie a použitia; tablet a telefón: počet automatických (F-T-Presmerovania).
        return new HtmlString(e(trans_choice('admin.redirects.summary', $count, ['count' => $count]))
            .'<span class="admin-mobile-hidden admin-tablet-hidden"> · '.e(__('admin.redirects.summary_hint'))
            .($hits > 0 ? ' · '.e(trans_choice('admin.redirects.summary_hits', $hits, ['count' => Number::format($hits)])) : '').'</span>'
            .($automatic > 0 ? '<span class="admin-desktop-hidden"> · '.e(trans_choice('admin.redirects.summary_automatic', $automatic, ['count' => $automatic])).'</span>' : ''));
    }

    /** Triedenie tlačidlom v lište zoznamu; prvé je predvolené (F-Presmerovania). */
    public static function listSorts(): array
    {
        return [
            'hits' => ['label' => __('admin.redirects.sort_hits'), 'column' => 'hits', 'direction' => 'desc'],
            'newest' => ['label' => __('admin.list.sort.newest'), 'column' => 'created_at', 'direction' => 'desc'],
            'oldest' => ['label' => __('admin.list.sort.oldest'), 'column' => 'created_at', 'direction' => 'asc'],
        ];
    }

    public function getTabs(): array
    {
        $t = fn (string $key) => __('admin.redirects.tabs.'.$key);
        $count = fn (?callable $scope = null) => ($scope ? $scope(Redirect::query()) : Redirect::query())->count();
        $manual = fn (Builder $query) => $query->where('is_automatic', false);
        $automatic = fn (Builder $query) => $query->where('is_automatic', true);
        $unused = fn (Builder $query) => $query->where('hits', 0);

        return [
            'all' => Tab::make($t('all'))->badge($count()),
            'manual' => Tab::make($t('manual'))->badge($count($manual))->modifyQueryUsing($manual),
            'automatic' => Tab::make($t('automatic'))->badge($count($automatic))->modifyQueryUsing($automatic),
            'unused' => Tab::make($t('unused'))->badge($count($unused))->modifyQueryUsing($unused),
        ];
    }

    protected function panelName(): string
    {
        return 'redirect';
    }
}
