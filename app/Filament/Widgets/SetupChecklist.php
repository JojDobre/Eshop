<?php

namespace App\Filament\Widgets;

use App\Core\Setup\SetupChecklist as Checklist;
use App\Settings\GeneralSettings;
use Filament\Notifications\Notification;
use Filament\Widgets\Widget;
use Throwable;

/**
 * Kontrolný zoznam „Spustenie obchodu“ na nástenke: čo ešte chýba, aby obchod mohol predávať.
 * Zmizne, keď je všetko hotové alebo keď ho obchodník skryje.
 */
class SetupChecklist extends Widget
{
    protected static ?int $sort = -10;

    // Zoznam je rýchly (pár dotazov), zobrazí sa hneď s nástenkou.
    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.setup-checklist';

    public static function canView(): bool
    {
        if (! (auth()->user()?->can('settings.manage') ?? false)) {
            return false;
        }

        try {
            if (app(GeneralSettings::class)->setup_checklist_dismissed) {
                return false;
            }
        } catch (Throwable) {
            return false;
        }

        return ! app(Checklist::class)->isComplete();
    }

    /**
     * @return list<array{key: string, label: string, help: string, done: bool, url: ?string, action: string}>
     */
    public function steps(): array
    {
        return app(Checklist::class)->steps();
    }

    public function dismiss(): void
    {
        $settings = app(GeneralSettings::class);
        $settings->setup_checklist_dismissed = true;
        $settings->save();

        Notification::make()->success()->title(__('admin.setup.dismissed'))->send();
        $this->redirect(request()->header('Referer') ?: url('/admin'));
    }
}
