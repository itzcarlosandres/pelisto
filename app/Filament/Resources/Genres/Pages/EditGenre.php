<?php

namespace App\Filament\Resources\Genres\Pages;

use App\Filament\Resources\Genres\GenreResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\Support\Htmlable;

class EditGenre extends EditRecord
{
    protected static string $resource = GenreResource::class;

    protected Width|string|null $maxContentWidth = Width::Full;

    public function getTitle(): string|Htmlable
    {
        return 'Editar Categoría: '.$this->getRecord()->name;
    }

    public function getSubheading(): ?string
    {
        return 'Personaliza el nombre, slug y la apariencia visual de la insignia para este género.';
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->label('Eliminar categoría'),
        ];
    }
}
