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
                // Telefón (F-M-Pouzivatelia): iniciály, meno a „rola · posledné prihlásenie“.
                AdminColumns::mobileRow(
                    tile: fn (User $record) => [...AdminColumns::paletteTone((int) $record->getKey() - 1), 'text' => AdminColumns::initials($record->name)],
                    title: fn (User $record) => $record->is(auth()->user()) ? $record->name.' '.__('admin.users.you') : $record->name,
                    meta: fn (User $record) => collect([
                        $record->roles->pluck('name')->map(fn (string $role) => __('admin.roles.'.$role))->join(', ') ?: __('admin.users.no_roles'),
                        ! $record->is_active ? __('admin.users.inactive') : ($record->last_login_at ? self::lastLogin($record->last_login_at) : null),
                    ])->filter()->join(' · '),
                ),
                ViewColumn::make('avatar')->label('')->view('filament.tables.initials')->width('1%')->extraCellAttributes(['data-mobile' => 'hidden']),
                TextColumn::make('name')
                    ->label(__('admin.users.label'))
                    ->weight('medium')
                    ->formatStateUsing(fn (string $state, User $record) => $record->is(auth()->user()) ? $state.' '.__('admin.users.you') : $state)
                    ->description(fn (User $record) => $record->email)
                    ->searchable(['name', 'email'])
                    ->sortable()
                    ->extraCellAttributes(['data-mobile' => 'hidden']),
                TextColumn::make('roles.name')
                    ->label(__('admin.users.roles'))
                    ->formatStateUsing(fn (string $state) => __('admin.roles.'.$state))
                    ->badge()
                    ->color(fn (string $state) => $state === 'super-admin' ? 'primary' : 'gray')
                    ->icon(fn (string $state) => $state === 'super-admin' ? Heroicon::OutlinedShieldCheck : null)
                    ->placeholder(__('admin.users.no_roles'))
                    ->visibleFrom('xl'),
                TextColumn::make('is_active')
                    ->label(__('admin.users.status'))
                    ->formatStateUsing(fn (bool $state) => new HtmlString('<span class="admin-pill admin-pill-dot is-'.($state ? 'success' : 'gray').'">'.e(__($state ? 'admin.users.active' : 'admin.users.inactive')).'</span>'))
                    ->extraCellAttributes(['data-mobile' => 'hidden']),
                TextColumn::make('last_login_at')
                    ->label(__('admin.users.last_login_at'))
                    ->formatStateUsing(fn (Carbon $state) => self::lastLogin($state))
                    ->placeholder(__('admin.users.never'))
                    ->color('gray')
                    ->sortable()
                    ->visibleFrom('xl'),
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

    /** Posledné prihlásenie: „práve teraz“, „dnes 7:45“, „2. 12. 2026“. */
    private static function lastLogin(Carbon $at): string
    {
        return $at->diffInMinutes() < 5 ? __('admin.users.just_now') : AdminColumns::relativeDay($at).($at->isToday() || $at->isYesterday() ? ' '.$at->format('H:i') : '');
    }
}
