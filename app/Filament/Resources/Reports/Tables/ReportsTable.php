<?php

namespace App\Filament\Resources\Reports\Tables;

use App\Models\Report;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ReportsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('torrent.movie.title')
                    ->label('Película')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('torrent.quality')
                    ->label('Calidad')
                    ->badge(),

                TextColumn::make('reason')
                    ->label('Motivo')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'dead_link' => 'Enlace caído',
                        'fake' => 'Falso',
                        'bad_audio' => 'Audio defectuoso',
                        'wrong_movie' => 'Película incorrecta',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'dead_link' => 'danger',
                        'fake' => 'warning',
                        default => 'gray',
                    }),

                TextColumn::make('comment')
                    ->label('Comentario')
                    ->limit(50)
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('user_ip')
                    ->label('IP')
                    ->toggleable(),

                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'pending' ? 'Pendiente' : 'Resuelto')
                    ->color(fn (string $state): string => $state === 'pending' ? 'warning' : 'success'),

                TextColumn::make('created_at')
                    ->label('Reportado')
                    ->since()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        'pending' => 'Pendiente',
                        'resolved' => 'Resuelto',
                    ])
                    ->default('pending'),

                SelectFilter::make('reason')
                    ->label('Motivo')
                    ->options([
                        'dead_link' => 'Enlace caído',
                        'fake' => 'Falso',
                        'bad_audio' => 'Audio defectuoso',
                        'wrong_movie' => 'Película incorrecta',
                    ]),
            ])
            ->recordActions([
                Action::make('resolve')
                    ->label('Resolver')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->action(function (Report $record): void {
                        $record->update(['status' => 'resolved']);

                        Notification::make()
                            ->title('Reporte resuelto')
                            ->success()
                            ->send();
                    }),

                Action::make('disableTorrent')
                    ->label('Desactivar torrent')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(function (Report $record): void {
                        $record->torrent->delete();
                        $record->update(['status' => 'resolved']);

                        Notification::make()
                            ->title('Torrent desactivado')
                            ->body('El torrent se ha ocultado del catálogo público.')
                            ->success()
                            ->send();
                    }),

                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
