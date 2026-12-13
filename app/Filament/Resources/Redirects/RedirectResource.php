<?php

namespace App\Filament\Resources\Redirects;

use App\Filament\AdminGroup;
use App\Filament\Pages\Settings\ManageGeneralSettings;
use App\Filament\Resources\Redirects\Pages\ManageRedirects;
use App\Filament\Settings\InSettingsHub;
use App\Filament\Settings\SettingsSection;
use App\Filament\Settings\SettingsTile;
use App\Filament\Tables\AdminColumns;
use App\Models\Redirect;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Number;
use Illuminate\Validation\Rules\Unique;
use UnitEnum;

class RedirectResource extends Resource implements SettingsTile
{
    use InSettingsHub;

    protected static ?string $model = Redirect::class;

    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUturnRight;

    protected static ?int $navigationSort = 65;

    protected static ?string $slug = 'settings/redirects';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminGroup::Settings;
    }

    public static function getModelLabel(): string
    {
        return __('admin.redirects.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.redirects.plural');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('settings.manage') ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        $t = fn (string $key, array $replace = []) => __('admin.redirects.'.$key, $replace);

        return $schema->columns(1)->components([
            View::make('filament.notice')->viewData(['tone' => 'gray', 'icon' => 'heroicon-o-arrow-path', 'text' => $t('automatic_notice')])
                ->visible(fn (?Redirect $record) => $record?->is_automatic === true),
            View::make('filament.redirect-stats')->visible(fn (?Redirect $record) => $record !== null),
            TextInput::make('from_path')->label($t('from'))->helperText($t('from_help'))->required()->maxLength(500)
                ->extraInputAttributes(['class' => 'font-mono'])
                ->dehydrateStateUsing(fn (string $state) => Redirect::normalizePath($state))
                ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule) => $rule),
            TextInput::make('to_url')->label($t('to'))->helperText($t('to_help'))->required()->maxLength(1000)
                ->extraInputAttributes(['class' => 'font-mono']),
            ToggleButtons::make('status_code')->label($t('status'))->default(301)->inline()->grouped()
                ->options([301 => '301 – '.$t('permanent'), 302 => '302 – '.$t('temporary')])
                ->helperText($t('status_help')),
        ]);
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $key, array $replace = []) => __('admin.redirects.'.$key, $replace);

        return $table
            ->columns([
                // Stará a nová adresa pod sebou, automatické presmerovania so štítkom.
                ViewColumn::make('from_path')->label($t('from_to'))->view('filament.tables.redirect-path')
                    ->searchable(['from_path', 'to_url'])
                    ->extraCellAttributes(['data-mobile' => 'hidden']),
                TextColumn::make('status_code')->label($t('type'))
                    ->formatStateUsing(fn (int $state) => new HtmlString('<span class="admin-pill admin-code is-'.($state === 301 ? 'primary' : 'warning').'">'.$state.'</span>'))
                    ->extraCellAttributes(['data-mobile' => 'hidden']),
                TextColumn::make('hits')->label($t('hits'))->sortable()->alignEnd()->weight('medium')->numeric()
                    ->extraCellAttributes(['data-mobile' => 'hidden']),
                TextColumn::make('last_hit_at')->label($t('last_hit'))->since()->placeholder($t('never'))->sortable()->color('gray')
                    ->extraCellAttributes(['data-mobile' => 'hidden']),
                // Telefón: kód 301/302 v dlaždici, stará a nová adresa, počet použití vpravo (F-M-Presmerovania).
                AdminColumns::mobileRow(
                    tile: fn (Redirect $record) => [...($record->status_code === 301 ? ['bg' => '#eef2ff', 'fg' => '#4f46e5'] : ['bg' => '#fff7ed', 'fg' => '#c2410c']),
                        'text' => (string) $record->status_code],
                    title: fn (Redirect $record) => $record->from_path,
                    meta: fn (Redirect $record) => '→ '.$record->to_url,
                    amount: fn (Redirect $record) => Number::format((int) $record->hits).'×',
                ),
            ])
            ->searchPlaceholder($t('search'))
            ->defaultSort('hits', 'desc')
            ->extraAttributes(['class' => 'admin-redirects-table'])
            ->recordAction('edit')
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    Action::make('test')->label($t('test'))->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                        ->url(fn (Redirect $record) => url($record->from_path), shouldOpenInNewTab: true),
                    DeleteAction::make(),
                ])->icon(Heroicon::EllipsisHorizontal)->color('gray'),
            ])
            ->toolbarActions([DeleteBulkAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageRedirects::route('/')];
    }

    /** V menu pod položkou „ManageGeneralSettings“ (zobrazí sa po jej otvorení). */
    public static function getNavigationParentItem(): ?string
    {
        return ManageGeneralSettings::getNavigationLabel();
    }

    public static function settingsSection(): SettingsSection
    {
        return SettingsSection::Advanced;
    }

    protected static function settingsLangKey(): string
    {
        return 'admin.settings_hub.tiles.redirects';
    }
}
