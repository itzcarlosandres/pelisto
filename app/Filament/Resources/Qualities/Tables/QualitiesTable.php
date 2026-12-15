<?php

namespace App\Filament\Resources\Qualities\Tables;

use App\Models\Quality;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class QualitiesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Calidad')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->badge()
                    ->color(fn (Quality $record): string => $record->badge_color ?: 'info'),

                TextColumn::make('slug')
                    ->label('Slug')
                    ->fontFamily('mono')
                    ->color('gray')
                    ->searchable()
                    ->copyable()
                    ->copyMessage('Slug copiado'),

                TextColumn::make('resolution')
                    ->label('Resolución')
                    ->placeholder('Variable')
                    ->badge()
                    ->color('gray'),

                TextColumn::make('badge_color')
                    ->label('Color')
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'warning' => 'Dorado (4K)',
                        'success' => 'Verde (1080p)',
                        'info' => 'Celeste (720p)',
                        'primary' => 'Azul Índigo (WEB-DL)',
                        'purple' => 'Morado / HDR',
                        'orange' => 'Naranja (HDRip)',
                        'danger' => 'Rojo (CAM)',
                        'rose' => 'Rosa',
                        'teal' => 'Teal',
                        default => 'Gris Neutro',
                    })
                    ->badge()
                    ->color(fn (?string $state): string => $state ?: 'gray'),

                TextColumn::make('torrents_count')
                    ->label('Torrents Activos')
                    ->counts('torrents')
                    ->badge()
                    ->color('gray')
                    ->sortable()
                    ->alignCenter(),

                TextColumn::make('sort_order')
                    ->label('Prioridad')
                    ->sortable()
                    ->alignCenter(),

                IconColumn::make('is_active')
                    ->label('Estado')
                    ->boolean()
                    ->sortable()
                    ->alignCenter(),

                TextColumn::make('updated_at')
                    ->label('Actualizado')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('sort_order', 'asc')
            ->searchPlaceholder('Buscar por calidad, resolución o slug...')
            ->emptyStateHeading('No hay calidades configuradas')
            ->emptyStateDescription('Crea formatos de calidad para clasificar los enlaces torrent.')
            ->emptyStateIcon(Heroicon::OutlinedSparkles)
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
