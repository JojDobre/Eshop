<?php

namespace Modules\Blog\Filament\Resources\Comments\Pages;

use App\Filament\Settings\SettingsLinkAction;
use Filament\Resources\Pages\ManageRecords;
use Modules\Blog\Filament\Pages\ManageBlogSettings;
use Modules\Blog\Filament\Resources\Comments\CommentResource;

class ManageComments extends ManageRecords
{
    protected static string $resource = CommentResource::class;

    protected function getHeaderActions(): array
    {
        return [SettingsLinkAction::make(ManageBlogSettings::class)];
    }
}
