<?php

namespace App\Filament\Resources\SavedBlocks\Pages;

use App\Filament\Concerns\HasNewRecordTitle;
use App\Filament\Resources\SavedBlocks\SavedBlockResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSavedBlock extends CreateRecord
{
    use HasNewRecordTitle;

    protected static string $resource = SavedBlockResource::class;
}
