<?php

namespace App\Filament\Resources\MembershipCodes\Pages;

use App\Filament\Resources\MembershipCodes\MembershipCodeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMembershipCodes extends ListRecords
{
    protected static string $resource = MembershipCodeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Nuevo código'),
        ];
    }
}
