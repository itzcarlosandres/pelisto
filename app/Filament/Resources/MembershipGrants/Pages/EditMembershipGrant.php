<?php

namespace App\Filament\Resources\MembershipGrants\Pages;

use App\Filament\Resources\MembershipGrants\MembershipGrantResource;
use App\Models\MembershipGrant;
use App\Services\MembershipService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;

class EditMembershipGrant extends EditRecord
{
    protected static string $resource = MembershipGrantResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Editar membresía de '.$this->getRecord()->user->name;
    }

    protected function afterSave(): void
    {
        app(MembershipService::class)->recompute($this->getRecord()->user);
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->label('Eliminar registro')
                ->after(function (MembershipGrant $record): void {
                    app(MembershipService::class)->recompute($record->user);
                }),
        ];
    }
}
