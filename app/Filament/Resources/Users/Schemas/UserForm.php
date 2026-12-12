<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Filament\Tables\AdminColumns;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Html;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

use function Filament\Support\generate_icon_html;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->columns(2)
                ->schema([
                    // Posledné prihlásenie pri úprave existujúceho používateľa.
                    Html::make(fn (?User $record) => $record === null ? '' : new HtmlString('<div class="admin-panel-info">'
                        .generate_icon_html(Heroicon::OutlinedClock)?->toHtml()
                        .'<span>'.e(__('admin.users.last_login_at')).'</span><strong>'
                        .e($record->last_login_at ? AdminColumns::relativeDay($record->last_login_at).($record->last_login_at->isToday() || $record->last_login_at->isYesterday() ? ' '.$record->last_login_at->format('H:i') : '') : __('admin.users.never'))
                        .'</strong></div>'))
                        ->visibleOn('edit')
                        ->columnSpanFull(),
                    TextInput::make('name')
                        ->label(__('admin.users.name'))
                        ->required()
                        ->maxLength(120),
                    TextInput::make('email')
                        ->label(__('admin.users.email'))
                        ->email()
                        ->required()
                        ->maxLength(255)
                        ->unique(ignoreRecord: true),
                    TextInput::make('password')
                        ->label(__('admin.users.password'))
                        ->password()
                        ->revealable()
                        ->rule(Password::min(10)->letters()->numbers())
                        ->required(fn (string $operation) => $operation === 'create')
                        ->dehydrated(fn (?string $state) => filled($state))
                        ->helperText(fn (string $operation) => $operation === 'edit' ? __('admin.users.password_help_edit') : null)
                        ->autocomplete('new-password'),
                    Select::make('locale')
                        ->label(__('admin.users.locale'))
                        ->options(config('eshop.locales'))
                        ->default(fn () => app()->getLocale())
                        ->required()
                        ->native(false),
                    Select::make('roles')
                        ->label(__('admin.users.roles'))
                        ->relationship('roles', 'name')
                        ->getOptionLabelFromRecordUsing(fn (Role $record) => __('admin.roles.'.$record->name))
                        ->multiple()
                        ->preload()
                        ->required()
                        ->helperText(__('admin.users.roles_help')),
                    Toggle::make('is_active')
                        ->label(__('admin.users.is_active'))
                        ->helperText(__('admin.users.is_active_help'))
                        ->default(true),
                ]),
        ]);
    }
}
