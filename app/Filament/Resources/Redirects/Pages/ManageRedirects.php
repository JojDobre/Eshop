<?php

namespace App\Filament\Resources\Redirects\Pages;

use App\Filament\Concerns\HasSidePanel;
use App\Filament\Resources\Redirects\RedirectResource;
use App\Models\Redirect;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Number;

class ManageRedirects extends ManageRecords
{
    use HasSidePanel;

    protected static string $resource = RedirectResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->panelCreateAction()];
    }

    /** Podnadpis: počet presmerovaní, čo robia a koľkokrát sa použili. */
    public function getSubheading(): ?string
    {
        $count = Redirect::query()->count();
        $hits = (int) Redirect::query()->sum('hits');

        return collect([
            trans_choice('admin.redirects.summary', $count, ['count' => $count]),
            __('admin.redirects.summary_hint'),
            $hits > 0 ? trans_choice('admin.redirects.summary_hits', $hits, ['count' => Number::format($hits)]) : null,
        ])->filter()->implode(' · ');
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
