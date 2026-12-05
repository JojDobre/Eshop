<?php

namespace Modules\Forms\Filament\Resources\Forms\Pages;

use App\Filament\Concerns\HasNewRecordTitle;
use Filament\Resources\Pages\CreateRecord;
use Modules\Forms\Filament\Resources\Forms\FormResource;

class CreateForm extends CreateRecord
{
    use HasNewRecordTitle;

    protected static string $resource = FormResource::class;
}
