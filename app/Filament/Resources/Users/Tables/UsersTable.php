<?php

namespace App\Filament\Resources\Users\Tables;

use App\Filament\Tables\AdminColumns;
use App\Models\User;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ViewColumn::make('avatar')->label('')->view('filament.tables.initials')->width('1%'),
                TextColumn::make('name')
                    ->label(__('admin.users.label'))
                    ->weight('medium')
                    ->formatStateUsing(fn (string $state, User $record) => $record->is(auth()->user()) ? $state.' '.__('admin.users.you') : $state)
                    ->description(fn (User $record) => $record->email)
                    ->searchable(['name', 'email'])
                    ->sortable(),
                TextColumn::make('roles.name')
                    ->label(__('admin.users.roles'))
                    ->formatStateUsing(fn (string $state) => __('admin.roles.'.$state))
                    ->badge()
                    ->color(fn (string $state) => $state === 'super-admin' ? 'primary' : 'gray')
                    ->icon(fn (string $state) => $state === 'super-admin' ? Heroicon::OutlinedShieldCheck : null)
                    ->placeholder(__('admin.users.no_roles')),
                TextColumn::make('is_active')
                    ->label(__('admin.users.status'))
                    ->formatStateUsing(fn (bool $state) => new HtmlString('<span class="admin-pill admin-pill-dot is-'.($state ? 'success' : 'gray').'">'.e(__($state ? 'admin.users.active' : 'admin.users.inactive')).'</span>')),
                TextColumn::make('last_login_at')
                    ->label(__('admin.users.last_login_at'))
                    ->formatStateUsing(fn (Carbon $state) => $state->diffInMinutes() < 5 ? __('admin.users.just_now') : AdminColumns::relativeDay($state).($state->isToday() || $state->isYesterday() ? ' '.$state->format('H:i') : ''))
                    ->placeholder(__('admin.users.never'))
                    ->color('gray')
                    ->sortable(),
            ])
            ->defaultSort('name')
            ->filters([
                TernaryFilter::make('is_active')->label(__('admin.users.is_active')),
            ])
            ->searchPlaceholder(__('admin.users.search'))
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    DeleteAction::make(),
                ])->icon(Heroicon::EllipsisHorizontal)->color('gray'),
            ]);
    }
}
