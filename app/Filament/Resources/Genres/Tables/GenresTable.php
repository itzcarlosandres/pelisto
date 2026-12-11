<?php

namespace App\Filament\Resources\Genres\Tables;

use App\Models\Genre;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class GenresTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Categoría / Género')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->badge()
                    ->color(fn (Genre $record): string => $record->badge_color ?: 'purple'),

                TextColumn::make('slug')
                    ->label('Slug URL')
                    ->searchable()
                    ->fontFamily('mono')
                    ->color('gray')
                    ->copyable()
                    ->copyMessage('Slug copiado al portapapeles'),

                TextColumn::make('badge_color')
                    ->label('Color de Badge')
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'purple' => 'Morado / Violeta',
                        'primary' => 'Azul Índigo',
                        'info' => 'Azul Celeste',
                        'success' => 'Verde Esmeralda',
                        'warning' => 'Ámbar / Dorado',
                        'danger' => 'Rojo Carmesí',
                        'rose' => 'Rosa / Fucsia',
                        'teal' => 'Verde Azulado',
                        default => 'Gris Neutro',
                    })
                    ->badge()
                    ->color(fn (?string $state): string => $state ?: 'purple'),

                TextColumn::make('movies_count')
                    ->label('Películas')
                    ->counts('movies')
                    ->badge()
                    ->color('gray')
                    ->sortable()
                    ->alignCenter(),

                TextColumn::make('description')
                    ->label('Descripción')
                    ->limit(40)
                    ->placeholder('Sin descripción')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('updated_at')
                    ->label('Última modificación')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('name', 'asc')
            ->searchPlaceholder('Buscar categorías o slugs...')
            ->emptyStateHeading('No hay categorías registradas')
            ->emptyStateDescription('Crea la primera categoría o género para clasificar las películas del catálogo.')
            ->emptyStateIcon(Heroicon::OutlinedTag)
            ->recordActions([
                EditAction::make()
                    ->icon(Heroicon::OutlinedPencilSquare),
                DeleteAction::make()
                    ->icon(Heroicon::OutlinedTrash),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
