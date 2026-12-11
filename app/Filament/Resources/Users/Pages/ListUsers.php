<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label(__('admin.users.add')),
        ];
    }

    public function getSubheading(): ?string
    {
        return __('admin.users.subheading', [
            'count' => User::query()->count(),
            'admins' => User::query()->whereHas('roles', fn ($query) => $query->where('name', 'super-admin'))->count(),
        ]);
    }
}
