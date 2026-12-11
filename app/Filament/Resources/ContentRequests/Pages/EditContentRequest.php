<?php

namespace App\Filament\Resources\ContentRequests\Pages;

use App\Filament\Resources\ContentRequests\ContentRequestResource;
use Filament\Resources\Pages\EditRecord;

class EditContentRequest extends EditRecord
{
    protected static string $resource = ContentRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
