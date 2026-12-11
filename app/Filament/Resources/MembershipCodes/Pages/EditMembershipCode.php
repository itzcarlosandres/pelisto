<?php

namespace App\Filament\Resources\MembershipCodes\Pages;

use App\Filament\Resources\MembershipCodes\MembershipCodeResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;

class EditMembershipCode extends EditRecord
{
    protected static string $resource = MembershipCodeResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Editar código: '.$this->getRecord()->code;
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->label('Eliminar código'),
        ];
    }
}
