<?php

namespace App\Filament\Pages\Auth;

use Filament\Actions\Action;
use Filament\Auth\Pages\EditProfile as BaseEditProfile;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Arr;

/**
 * Môj profil: vľavo karta používateľa, vpravo osobné údaje a zmena hesla.
 */
class EditProfile extends BaseEditProfile
{
    public function getTitle(): string|Htmlable
    {
        return __('admin.profile.title');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.profile.title');
    }

    public static function getLabel(): string
    {
        return __('admin.profile.title');
    }

    public function getSubheading(): ?string
    {
        return __('admin.profile.subheading');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('headerSave')
                ->label(__('admin.save_changes'))
                // Telefón (F-M-Profil): plávajúce tlačidlo dole.
                ->extraAttributes(['class' => 'admin-floating-mobile'])
                ->action(fn () => $this->save()),
        ];
    }

    /** Ukladá sa tlačidlom v hlavičke, spodné tlačidlá nie sú potrebné. */
    protected function getFormActions(): array
    {
        return [];
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 4])->extraAttributes(['class' => 'admin-profile-grid'])->schema([
                View::make('filament.pages.profile-card')
                    ->viewData(['user' => $this->getUser()]),
                Group::make([
                    $this->getFormContentComponent(),
                    ...Arr::wrap($this->getMultiFactorAuthenticationContentComponent()),
                ])->columnSpan(['lg' => 3]),
            ]),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->inlineLabel(false)->components([
            Section::make(__('admin.profile.personal'))->columns(2)->schema([
                $this->getNameFormComponent(),
                $this->getEmailFormComponent(),
                Select::make('locale')
                    ->label(__('admin.profile.locale'))
                    ->helperText(__('admin.profile.locale_help'))
                    ->options(config('eshop.locales'))
                    ->required()
                    ->selectablePlaceholder(false)
                    ->native(false),
                View::make('filament.pages.profile-theme')->columnSpanFull(),
            ]),
            // Polia hesla sú viditeľné stále (ako v návrhu), povinné iba pri zmene hesla alebo e-mailu.
            Section::make(__('admin.profile.password'))->description(__('admin.profile.password_help'))->columns(2)->schema([
                $this->getPasswordFormComponent()->placeholder('••••••••'),
                $this->getPasswordConfirmationFormComponent()->placeholder('••••••••')
                    ->visible(true)->required(fn (Get $get): bool => filled($get('password'))),
                $this->getCurrentPasswordFormComponent()
                    ->visible(true)
                    ->required(fn (Get $get): bool => filled($get('password')) || ($get('email') !== $this->getUser()->getAttributeValue('email')))
                    ->placeholder(__('admin.profile.current_placeholder'))
                    ->belowContent(__('admin.profile.current_help')),
            ]),
        ]);
    }

    protected function afterSave(): void
    {
        // Nový jazyk sa prejaví po obnovení stránky.
        $this->redirect(static::getUrl(), navigate: false);
    }
}
