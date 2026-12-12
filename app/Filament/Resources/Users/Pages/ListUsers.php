<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Concerns\HasSidePanel;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Model;

class ListUsers extends ListRecords
{
    use HasSidePanel;

    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->panelCreateAction()];
    }

    public function getSubheading(): ?string
    {
        $count = User::query()->count();
        $admins = User::query()->whereHas('roles', fn ($query) => $query->where('name', User::ROLE_SUPER_ADMIN))->count();

        return trans_choice('admin.users.summary_users', $count, ['count' => $count])
            .' · '.trans_choice('admin.users.summary_admins', $admins, ['count' => $admins]);
    }

    protected function panelName(): string
    {
        return 'user';
    }

    /** Heslo sa do formulára nikdy nenačíta. */
    protected function panelRecordData(array $data, Model $record): array
    {
        unset($data['password']);

        return $data;
    }
}
