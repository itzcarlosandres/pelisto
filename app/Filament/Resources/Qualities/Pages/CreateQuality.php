<?php

namespace App\Filament\Resources\Qualities\Pages;

use App\Filament\Resources\Qualities\QualityResource;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\Support\Htmlable;

class CreateQuality extends CreateRecord
{
    protected static string $resource = QualityResource::class;

    protected Width|string|null $maxContentWidth = Width::Full;

    public function getTitle(): string|Htmlable
    {
        return 'Crear Calidad de Vídeo';
    }

    public function getSubheading(): ?string
    {
        return 'Añade una resolución o formato para catalogar y etiquetar los torrents.';
    }
}
