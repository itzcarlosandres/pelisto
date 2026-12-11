<?php

namespace App\Filament\Resources\Movies\Pages;

use App\Filament\Resources\Movies\MovieResource;
use App\Filament\Widgets\MovieCatalogPulse;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Enums\Width;

class ListMovies extends ListRecords
{
    protected static string $resource = MovieResource::class;

    protected Width|string|null $maxContentWidth = Width::Full;

    public function getTitle(): string
    {
        return 'Biblioteca de películas';
    }

    public function getSubheading(): ?string
    {
        return 'Organiza las fichas, revisa su publicación y mantiene disponibles sus archivos.';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Añadir película')
                ->icon('heroicon-o-plus'),
        ];
    }

    /** @return array<class-string> */
    protected function getHeaderWidgets(): array
    {
        return [
            MovieCatalogPulse::class,
        ];
    }
}
