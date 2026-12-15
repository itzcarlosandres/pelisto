<?php

namespace App\Filament\Resources\Series\Tables;

use App\Jobs\EnrichMediaWithAiJob;
use App\Models\Series;
use App\Services\DeepSeekService;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Collection;

class SeriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('poster_path')
                    ->label('Póster')
                    ->disk('public')
                    ->height(60)
                    ->getStateUsing(fn (Series $record): ?string => $record->poster_path
                        ? asset('storage/'.$record->poster_path)
                        : asset('images/no-poster.svg')),

                TextColumn::make('title')
                    ->label('Título')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Series $record): ?string => $record->original_title)
                    ->weight('bold'),

                TextColumn::make('first_air_year')
                    ->label('Año')
                    ->sortable()
                    ->alignCenter(),

                TextColumn::make('number_of_seasons')
                    ->label('Temporadas')
                    ->suffix(' temp.')
                    ->badge()
                    ->color('info')
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('genres.name')
                    ->label('Géneros')
                    ->badge()
                    ->color('purple')
                    ->separator(',')
                    ->toggleable(),

                TextColumn::make('rating_tmdb')
                    ->label('TMDb')
                    ->numeric(1)
                    ->sortable()
                    ->alignCenter(),

                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->colors([
                        'success' => 'published',
                        'info' => 'returning',
                        'warning' => 'ended',
                        'gray' => 'draft',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'published' => 'Publicada',
                        'returning' => 'En emisión',
                        'ended' => 'Finalizada',
                        'draft' => 'Borrador',
                        default => $state,
                    })
                    ->alignCenter(),

                IconColumn::make('is_featured')
                    ->label('Destacada')
                    ->boolean()
                    ->alignCenter(),
            ])
            ->defaultSort('updated_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        'published' => 'Publicada',
                        'returning' => 'En emisión',
                        'ended' => 'Finalizada',
                        'draft' => 'Borrador',
                    ]),

                TernaryFilter::make('is_featured')
                    ->label('Destacadas'),
            ])
            ->actions([
                EditAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    BulkAction::make('enrich_ai')
                        ->label('Enriquecer con IA (DeepSeek)')
                        ->icon('heroicon-o-sparkles')
                        ->color('info')
                        ->visible(fn (): bool => app(DeepSeekService::class)->isConfigured())
                        ->requiresConfirmation()
                        ->action(function (Collection $records): void {
                            $records->each(fn (Series $series) => EnrichMediaWithAiJob::dispatch('series', $series->id, true));
                            Notification::make()
                                ->title($records->count().' series enviadas a la cola de DeepSeek')
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ]);
    }
}
