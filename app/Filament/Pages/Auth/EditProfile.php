<?php

namespace App\Filament\Pages\Auth;

use Filament\Actions\Action;
use Filament\Auth\Pages\EditProfile as BaseEditProfile;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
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
                ->label(__('filament-panels::auth/pages/edit-profile.form.actions.save.label'))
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
            Grid::make(['default' => 1, 'lg' => 4])->schema([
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
                    ->native(false),
                View::make('filament.pages.profile-theme')->columnSpanFull(),
            ]),
            Section::make(__('admin.profile.password'))->description(__('admin.profile.password_help'))->columns(2)->schema([
                $this->getPasswordFormComponent(),
                $this->getPasswordConfirmationFormComponent(),
                $this->getCurrentPasswordFormComponent(),
            ]),
        ]);
    }

    protected function afterSave(): void
    {
        // Nový jazyk sa prejaví po obnovení stránky.
        $this->redirect(static::getUrl(), navigate: false);
    }
}
