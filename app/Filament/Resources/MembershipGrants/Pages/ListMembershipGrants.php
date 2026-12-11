<?php

namespace App\Filament\Resources\MembershipGrants\Pages;

use App\Filament\Resources\MembershipGrants\MembershipGrantResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMembershipGrants extends ListRecords
{
    protected static string $resource = MembershipGrantResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Otorgar membresía'),
        ];
    }
}
