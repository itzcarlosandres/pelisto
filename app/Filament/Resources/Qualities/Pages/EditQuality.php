<?php

namespace App\Filament\Resources\Qualities\Pages;

use App\Filament\Resources\Qualities\QualityResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\Support\Htmlable;

class EditQuality extends EditRecord
{
    protected static string $resource = QualityResource::class;

    protected Width|string|null $maxContentWidth = Width::Full;

    public function getTitle(): string|Htmlable
    {
        return 'Editar Calidad: '.$this->getRecord()->name;
    }

    public function getSubheading(): ?string
    {
        return 'Ajusta la resolución, prioridad de ordenación y el color del badge para esta calidad de vídeo.';
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->label('Eliminar calidad'),
        ];
    }
}
