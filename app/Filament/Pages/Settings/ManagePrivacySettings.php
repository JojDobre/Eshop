<?php

namespace App\Filament\Pages\Settings;

use App\Core\Privacy\DataRetention;
use App\Filament\Settings\SettingsSection;
use App\Settings\PrivacySettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;

/**
 * Ochrana osobných údajov: ako dlho sa uchovávajú jednotlivé údaje (GDPR).
 */
class ManagePrivacySettings extends BaseSettingsPage
{
    protected static string $settings = PrivacySettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?int $navigationSort = 45;

    protected static ?string $slug = 'settings/privacy';

    public static function getNavigationLabel(): string
    {
        return __('admin.privacy.title');
    }

    public function getTitle(): string
    {
        return __('admin.privacy.title');
    }

    public function getSubheading(): ?string
    {
        return __('admin.privacy.intro');
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $retention = app(DataRetention::class);

        foreach ($retention->all() as $key => $policy) {
            $data['retention'][$key] = ['enabled' => $retention->isEnabled($policy), 'days' => $retention->days($policy)];
        }

        return $data;
    }

    public function form(Schema $schema): Schema
    {
        $rows = [];

        // Každá lehota je riadok: názov a popis vľavo, počet dní a prepínač vpravo.
        foreach (app(DataRetention::class)->all() as $key => $policy) {
            $rows[] = Flex::make([
                Group::make([
                    Text::make(($policy->label)())->weight(FontWeight::SemiBold),
                    Text::make(($policy->description)())->color('gray')->size(TextSize::Small),
                ])->extraAttributes(['class' => 'admin-retention-text']),
                TextInput::make("retention.{$key}.days")->label(__('admin.privacy.days'))->hiddenLabel()->integer()->required()
                    ->minValue($policy->minDays)->maxValue(36500)->suffix(__('admin.privacy.days_suffix'))
                    ->extraFieldWrapperAttributes(['class' => 'admin-retention-days'])->grow(false),
                Toggle::make("retention.{$key}.enabled")->label(__('admin.privacy.enabled'))->hiddenLabel()->grow(false),
            ])->verticallyAlignCenter()->from('sm')->extraAttributes(['class' => 'admin-retention-row']);
        }

        return $schema->components([
            Section::make(__('admin.privacy.section'))->description(__('admin.privacy.section_help'))
                ->extraAttributes(['class' => 'admin-retention'])->schema($rows),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('run')
                ->label(__('admin.privacy.run'))
                ->icon(Heroicon::OutlinedPlay)
                ->requiresConfirmation()
                ->modalDescription(__('admin.privacy.run_confirm'))
                ->action(function (): void {
                    $results = app(DataRetention::class)->run();
                    Notification::make()->success()->title(__('admin.privacy.run_done', ['count' => array_sum($results)]))->send();
                }),
        ];
    }

    /** V menu pod položkou „ManageGeneralSettings“ (zobrazí sa po jej otvorení). */
    public static function getNavigationParentItem(): ?string
    {
        return ManageGeneralSettings::getNavigationLabel();
    }

    public static function settingsSection(): SettingsSection
    {
        return SettingsSection::Legal;
    }

    protected static function settingsLangKey(): string
    {
        return 'admin.settings_hub.tiles.privacy';
    }
}
