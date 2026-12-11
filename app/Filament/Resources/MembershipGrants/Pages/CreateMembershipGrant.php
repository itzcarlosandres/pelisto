<?php

namespace App\Filament\Resources\MembershipGrants\Pages;

use App\Filament\Resources\MembershipGrants\MembershipGrantResource;
use App\Services\MembershipService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Htmlable;

class CreateMembershipGrant extends CreateRecord
{
    protected static string $resource = MembershipGrantResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Otorgar membresía';
    }

    public function getSubheading(): ?string
    {
        return 'Elige el usuario, el nivel y la duración. Su nivel se actualizará al guardar.';
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();

        return $data;
    }

    protected function afterCreate(): void
    {
        app(MembershipService::class)->recompute($this->getRecord()->user);
    }
}
