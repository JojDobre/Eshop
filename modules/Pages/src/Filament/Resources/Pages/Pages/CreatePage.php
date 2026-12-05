<?php

namespace Modules\Pages\Filament\Resources\Pages\Pages;

use App\Filament\Concerns\HasNewRecordTitle;
use Filament\Resources\Pages\CreateRecord;
use Modules\Pages\Filament\Resources\Pages\PageResource;

class CreatePage extends CreateRecord
{
    use HasNewRecordTitle;

    protected static string $resource = PageResource::class;
}
