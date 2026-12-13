<?php

namespace Modules\Returns\Filament\Resources\ReturnRequests\Pages;

use App\Filament\Tables\HasListSort;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Modules\Returns\Filament\Resources\ReturnRequests\ReturnRequestResource;
use Modules\Returns\Models\ReturnRequest;
use Modules\Returns\ReturnOutcome;
use Modules\Returns\ReturnStatus;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListReturnRequests extends ListRecords
{
    use HasListSort;

    protected static string $resource = ReturnRequestResource::class;

    /** Triedenie tlačidlom v lište tabuľky (F-Vratenia: „Podľa lehoty“). */
    public static function listSorts(): array
    {
        return [
            'deadline' => ['label' => __('returns::admin.sort_deadline'), 'column' => 'deadline_at', 'direction' => 'asc'],
            'newest' => ['label' => __('admin.list.sort.newest'), 'column' => 'created_at', 'direction' => 'desc'],
            'oldest' => ['label' => __('admin.list.sort.oldest'), 'column' => 'created_at', 'direction' => 'asc'],
        ];
    }

    /** Na mobile kratší nadpis „Vrátenia“ (F-M-Vratenia). */
    public function getHeading(): string|Htmlable
    {
        return new HtmlString('<span class="admin-mobile-hidden">'.e(__('returns::admin.plural')).'</span>'
            .'<span class="admin-mobile-only">'.e(__('returns::admin.plural_short')).'</span>');
    }

    public function getPageClasses(): array
    {
        return [...parent::getPageClasses(), 'admin-mhead-top'];
    }

    protected function getHeaderActions(): array
    {
        // Prehľad žiadostí na export (CSV pre Excel).
        return [
            ActionGroup::make([
                Action::make('export')->label(__('returns::admin.export'))->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
                    ->action(fn (): StreamedResponse => response()->streamDownload(function (): void {
                        $out = fopen('php://output', 'w');
                        fwrite($out, "\xEF\xBB\xBF");
                        $t = fn (string $key) => __('returns::admin.'.$key);
                        fputcsv($out, [$t('number'), $t('type'), $t('order'), $t('customer'), $t('items'), $t('reason'), $t('status'), $t('created_at'), $t('deadline_at'), $t('outcome'), $t('resolved_at')], ';');

                        ReturnRequest::query()->with('order')->orderBy('id')->each(function (ReturnRequest $request) use ($out): void {
                            fputcsv($out, [
                                $request->number, $request->type->getLabel(), $request->order?->number, $request->order?->billing_name,
                                $request->itemsSummary(), $request->reason, $request->status->getLabel(), $request->created_at->format('Y-m-d'),
                                $request->deadline_at->format('Y-m-d'), $request->outcome ? ReturnOutcome::from($request->outcome)->getLabel() : '', $request->resolved_at?->format('Y-m-d'),
                            ], ';');
                        });

                        fclose($out);
                    }, 'reklamacie-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8'])),
            ])->label(__('admin.settings_hub.settings_link'))->icon(Heroicon::OutlinedCog6Tooth)
                ->button()->color('gray')->extraAttributes(['class' => 'admin-settings-menu']),
        ];
    }

    /** Prehľad: koľko žiadostí čaká na vybavenie a kedy uplynie najbližšia lehota. */
    public function getSubheading(): string|Htmlable|null
    {
        $open = $this->open(ReturnRequest::query());
        $count = (clone $open)->count();
        $nearest = (clone $open)->orderBy('deadline_at')->first();

        $openText = trans_choice('returns::admin.summary_open', $count, ['count' => $count]);
        $wide = collect([
            $openText,
            $nearest ? trans_choice('returns::admin.summary_nearest', $nearest->daysLeft(), ['count' => $nearest->daysLeft()]) : null,
        ])->filter()->implode(' · ');

        // Na mobile iba počet na riešenie.
        return new HtmlString('<span class="admin-mobile-hidden">'.e($wide).'</span><span class="admin-mobile-only">'.e($openText).'</span>');
    }

    /** @return array<string, Tab> */
    public function getTabs(): array
    {
        $t = fn (string $key) => __('returns::admin.tabs.'.$key);

        return [
            'open' => Tab::make($t('open'))->badge($this->open(ReturnRequest::query())->count())->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $this->open($query)),
            'closed' => Tab::make($t('closed'))->badge($this->closed(ReturnRequest::query())->count())
                ->modifyQueryUsing(fn (Builder $query) => $this->closed($query)),
            'all' => Tab::make($t('all'))->badge(ReturnRequest::query()->count()),
        ];
    }

    private function open(Builder $query): Builder
    {
        return $query->whereNotIn('status', $this->closedStatuses());
    }

    private function closed(Builder $query): Builder
    {
        return $query->whereIn('status', $this->closedStatuses());
    }

    /** @return list<string> */
    private function closedStatuses(): array
    {
        return collect(ReturnStatus::cases())->filter(fn (ReturnStatus $status) => $status->isClosed())->map->value->values()->all();
    }
}
