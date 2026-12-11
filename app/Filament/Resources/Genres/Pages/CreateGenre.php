<?php

namespace App\Filament\Resources\Genres\Pages;

use App\Filament\Resources\Genres\GenreResource;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\Support\Htmlable;

class CreateGenre extends CreateRecord
{
    protected static string $resource = GenreResource::class;

    protected Width|string|null $maxContentWidth = Width::Full;

    public function getTitle(): string|Htmlable
    {
        return 'Crear Nueva Categoría / Género';
    }

    public function getSubheading(): ?string
    {
        return 'Configura el nombre, slug y la insignia visual para clasificar las películas del catálogo.';
    }
}
