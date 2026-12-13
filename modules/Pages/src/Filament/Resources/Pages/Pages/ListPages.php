<?php

namespace Modules\Pages\Filament\Resources\Pages\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Modules\Pages\Filament\Resources\Pages\PageResource;
use Modules\Pages\Models\Page;

class ListPages extends ListRecords
{
    protected static string $resource = PageResource::class;

    /** @var Collection<int, Page>|null */
    private ?Collection $pagesCache = null;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label(__('pages::admin.add'))];
    }

    /** Nápoveda v lište tabuľky (na mobile skrytá). */
    public function toolbarHint(): string
    {
        return __('pages::admin.footer_order_hint');
    }

    /** Podnadpis: počet stránok, odkazov v päte a stránok s upozornením; na mobile bez päty. */
    public function getSubheading(): string|Htmlable|null
    {
        $pages = $this->pages();
        $footer = $pages->where('show_in_footer', true)->count();
        $warned = $this->warnedIds()->count();

        $count = trans_choice('pages::admin.summary', $pages->count(), ['count' => $pages->count()]);
        $warnedText = $warned > 0 ? trans_choice('pages::admin.summary_warnings', $warned, ['count' => $warned]) : null;
        $wide = collect([$count, $footer > 0 ? trans_choice('pages::admin.summary_footer', $footer, ['count' => $footer]) : null, $warnedText])->filter()->implode(' · ');
        $mobile = collect([$count, $warnedText])->filter()->implode(' · ');

        return new HtmlString('<span class="admin-mobile-hidden">'.e($wide).'</span><span class="admin-mobile-only">'.e($mobile).'</span>');
    }

    public function getTabs(): array
    {
        $pages = $this->pages();
        $warned = $this->warnedIds();
        $t = fn (string $key) => __('pages::admin.tabs.'.$key);

        return [
            'all' => Tab::make($t('all'))->badge($pages->count()),
            'visible' => Tab::make($t('visible'))->badge($pages->where('is_visible', true)->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_visible', true)),
            'hidden' => Tab::make($t('hidden'))->badge($pages->where('is_visible', false)->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_visible', false)),
            'footer' => Tab::make($t('footer'))->badge($pages->where('show_in_footer', true)->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('show_in_footer', true)),
            'warnings' => Tab::make($t('warnings'))->badge($warned->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->whereKey($warned->all())),
        ];
    }

    /** @return Collection<int, Page> */
    private function pages(): Collection
    {
        return $this->pagesCache ??= Page::query()->get();
    }

    /** @return Collection<int, int> */
    private function warnedIds(): Collection
    {
        return $this->pages()->filter(fn (Page $page) => PageResource::warnings($page) !== [])->pluck('id')->values();
    }
}
