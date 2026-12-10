<?php

namespace Modules\Reviews\Filament\Resources\Reviews\Pages;

use App\Filament\Concerns\HasStatusTabs;
use App\Filament\Settings\SettingsLinkAction;
use Filament\Resources\Pages\ManageRecords;
use Modules\Reviews\Filament\Pages\ManageReviewSettings;
use Modules\Reviews\Filament\Resources\Reviews\ReviewResource;
use Modules\Reviews\Models\Review;

class ManageReviews extends ManageRecords
{
    use HasStatusTabs;

    protected static string $resource = ReviewResource::class;

    protected function statusTabs(): array
    {
        return self::columnTabs('status', [Review::PENDING, Review::APPROVED, Review::REJECTED], fn (string $status) => __('reviews::admin.statuses.'.$status));
    }

    /** Prehľad: priemer schválených hodnotení, ich počet a koľko čaká na schválenie. */
    public function getSubheading(): ?string
    {
        $approved = Review::query()->where('status', Review::APPROVED);
        $count = (clone $approved)->count();
        $pending = Review::query()->where('status', Review::PENDING)->count();

        return collect([
            $count > 0 ? __('reviews::admin.summary_average', ['avg' => number_format((float) (clone $approved)->avg('rating'), 1, ',', '')]) : null,
            trans_choice('reviews::admin.summary_count', $count, ['count' => $count]),
            $pending > 0 ? __('reviews::admin.summary_pending', ['count' => $pending]) : null,
        ])->filter()->implode(' · ');
    }

    protected function getHeaderActions(): array
    {
        return [SettingsLinkAction::make(ManageReviewSettings::class)];
    }
}
