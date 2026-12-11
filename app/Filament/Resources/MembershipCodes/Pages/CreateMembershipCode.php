<?php

namespace App\Filament\Resources\MembershipCodes\Pages;

use App\Filament\Resources\MembershipCodes\MembershipCodeResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Htmlable;

class CreateMembershipCode extends CreateRecord
{
    protected static string $resource = MembershipCodeResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Crear código de membresía';
    }

    public function getSubheading(): ?string
    {
        return 'Define el nivel, la duración y el número de canjes disponibles.';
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
}
