<?php

namespace App\Filament\Pages\Settings;

use App\Core\Support\Currencies;
use App\Core\Support\EcbRates;
use App\Filament\Forms\FeatureNotice;
use App\Filament\Settings\SettingsSection;
use App\Settings\CurrencySettings;
use App\Settings\GeneralSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Throwable;

class ManageCurrencySettings extends BaseSettingsPage
{
    protected static string $settings = CurrencySettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCurrencyEuro;

    protected static ?int $navigationSort = 12;

    protected static ?string $slug = 'settings/currencies';

    public static function getNavigationLabel(): string
    {
        return __('admin.currencies.title');
    }

    public function getTitle(): string
    {
        return __('admin.currencies.title');
    }

    public function form(Schema $schema): Schema
    {
        $t = fn (string $key, array $replace = []) => __('admin.currencies.'.$key, $replace);
        $default = app(GeneralSettings::class)->default_currency;
        $others = collect(config('eshop.currencies'))->except($default);

        // Riadok meny: kód, kurz (v jednotkách meny za 1 predvolenú) a spôsob zaokrúhlenia.
        $rows = $others->map(fn (string $symbol, string $code) => Grid::make(['default' => 1, 'sm' => 12])
            ->visible(fn (Get $get) => in_array($code, $get('enabled') ?? [], true))
            ->extraAttributes(['class' => 'admin-rate-row'])
            ->schema([
                Text::make($code)->weight(FontWeight::SemiBold)->columnSpan(['default' => 1, 'sm' => 2]),
                TextInput::make("rates.{$code}")
                    ->label($t('rate', ['currency' => $code, 'default' => $default]))
                    ->hiddenLabel()
                    ->suffix($t('rate', ['currency' => $code, 'default' => $default]))
                    ->numeric()->minValue(0.000001)
                    ->required(fn (Get $get) => in_array($code, $get('enabled') ?? [], true))
                    ->columnSpan(['default' => 1, 'sm' => 5]),
                Select::make("rounding.{$code}")
                    ->label($t('rounding'))
                    ->hiddenLabel()
                    ->options([
                        Currencies::ROUND_MATH => $t('rounding_math'),
                        Currencies::ROUND_WHOLE => $t('rounding_whole'),
                        Currencies::ROUND_NINETY_NINE => $t('rounding_ninety_nine'),
                    ])
                    ->default(Currencies::ROUND_MATH)
                    ->native(false)
                    ->columnSpan(['default' => 1, 'sm' => 5]),
            ]))->values()->all();

        return $schema->components([
            static::infoNotice($t('intro', ['default' => $default])),
            Section::make($t('enabled'))
                ->schema([
                    FeatureNotice::make('core.currencies', 'multicurrency_enabled'),
                    CheckboxList::make('enabled')
                        ->label($t('enabled'))
                        ->hiddenLabel()
                        ->options($others->mapWithKeys(fn (string $symbol, string $code) => [$code => "{$code} ({$symbol})"])->all())
                        // Meny sa vyberajú vždy (bez nich sa viac mien nedá zapnúť vo Funkciách obchodu).
                        ->extraAttributes(['class' => 'admin-chip-checks'])
                        ->live(),
                    // Automatické kurzy sa zapínajú vo Funkciách obchodu, tu je iba čas poslednej aktualizácie.
                    Hidden::make('auto_update'),
                ]),
            Section::make($t('rates'))
                ->description(fn (Get $get) => ! $get('multicurrency_enabled') ? null : (app(CurrencySettings::class)->rates_updated_at
                    ? $t('updated_at', ['time' => Carbon::parse(app(CurrencySettings::class)->rates_updated_at)->diffForHumans()])
                    : $t('auto_update_help')))
                ->visible(fn (Get $get) => ($get('enabled') ?? []) !== [])
                ->schema($rows),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('updateRates')
                ->label(__('admin.currencies.update_now'))
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->action(function (EcbRates $ecb): void {
                    try {
                        $ecb->update();
                    } catch (Throwable $e) {
                        Notification::make()->danger()->title(__('admin.currencies.update_failed'))->body($e->getMessage())->persistent()->send();

                        return;
                    }

                    $this->fillForm();
                    Notification::make()->success()->title(__('admin.currencies.updated'))->send();
                }),
        ];
    }

    protected function afterSave(): void
    {
        app(Currencies::class)->refresh();
    }

    /** V menu pod položkou „ManageGeneralSettings“ (zobrazí sa po jej otvorení). */
    public static function getNavigationParentItem(): ?string
    {
        return ManageGeneralSettings::getNavigationLabel();
    }

    public static function settingsSection(): SettingsSection
    {
        return SettingsSection::Shop;
    }

    protected static function settingsLangKey(): string
    {
        return 'admin.settings_hub.tiles.currencies';
    }
}
