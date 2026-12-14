<?php

namespace App\Filament\Resources\ContentRequests\Tables;

use App\Filament\Resources\Movies\MovieResource;
use App\Filament\Resources\Series\SeriesResource;
use App\Models\ContentRequest;
use App\Models\Movie;
use App\Models\Series;
use App\Services\MovieMetadataService;
use App\Services\SeriesMetadataService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ContentRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('poster_path')
                    ->label('Póster')
                    ->getStateUsing(fn (ContentRequest $record): ?string => $record->poster_path
                        ? 'https://image.tmdb.org/t/p/w92'.$record->poster_path
                        : null)
                    ->imageWidth(40)
                    ->imageHeight(60)
                    ->defaultImageUrl(url('/images/placeholder-poster.svg')),

                TextColumn::make('title')
                    ->label('Título solicitado')
                    ->searchable()
                    ->wrap()
                    ->weight('bold')
                    ->description(function (ContentRequest $record): string {
                        $parts = [];
                        if ($record->tmdb_id) {
                            $parts[] = 'TMDb #'.$record->tmdb_id;
                        }
                        if (filled($record->note)) {
                            $parts[] = $record->note;
                        }

                        return implode(' · ', $parts) ?: 'Sin información adicional';
                    }),

                TextColumn::make('type')
                    ->label('Tipo')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'movie' ? 'Película' : 'Serie')
                    ->color(fn (string $state): string => $state === 'movie' ? 'info' : 'purple'),

                TextColumn::make('year')
                    ->label('Año')
                    ->placeholder('—'),

                TextColumn::make('user.name')
                    ->label('Solicitante')
                    ->searchable()
                    ->description(fn (ContentRequest $record): ?string => $record->user?->email),

                TextColumn::make('status')
                    ->label('Estado')
                    ->formatStateUsing(fn (string $state): string => ContentRequest::STATUSES[$state] ?? $state)
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'available' => 'success',
                        'rejected' => 'danger',
                        'reviewing' => 'info',
                        default => 'warning',
                    }),

                TextColumn::make('created_at')
                    ->label('Solicitado')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Estado')->options(ContentRequest::STATUSES),
                SelectFilter::make('type')->label('Tipo')->options(['movie' => 'Películas', 'series' => 'Series']),
            ])
            ->recordActions([
                Action::make('import_tmdb')
                    ->label('Importar')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->visible(fn (ContentRequest $record): bool => filled($record->tmdb_id) && $record->status !== 'available')
                    ->requiresConfirmation()
                    ->modalHeading(fn (ContentRequest $record): string => 'Importar «'.$record->title.'» desde TMDb')
                    ->modalDescription('Se importará la ficha completa (sinopsis, póster, géneros y reparto) y el pedido quedará marcado como Disponible.')
                    ->action(function (ContentRequest $record): void {
                        try {
                            if ($record->type === 'movie') {
                                $service = app(MovieMetadataService::class);
                                $payload = $service->prepare('tmdb', (string) $record->tmdb_id);
                                $movie = $service->findExistingMovie($payload);

                                if (! $movie) {
                                    $movie = Movie::create([
                                        'title' => $payload['title'] ?? $record->title,
                                        'original_title' => $payload['original_title'] ?? null,
                                        'synopsis' => $payload['synopsis'] ?? null,
                                        'release_year' => $payload['release_year'] ?? $record->year,
                                        'duration_minutes' => $payload['duration_minutes'] ?? null,
                                        'tmdb_id' => $payload['tmdb_id'] ?? $record->tmdb_id,
                                        'imdb_id' => $payload['imdb_id'] ?? null,
                                        'poster_path' => $payload['poster_path'] ?? null,
                                        'backdrop_path' => $payload['backdrop_path'] ?? null,
                                        'trailer_youtube_id' => $payload['trailer_youtube_id'] ?? null,
                                        'rating_tmdb' => $payload['rating_tmdb'] ?? null,
                                        'imdb_rating' => $payload['imdb_rating'] ?? null,
                                        'status' => 'published',
                                    ]);

                                    if (! empty($payload['genre_ids'])) {
                                        $movie->genres()->sync($payload['genre_ids']);
                                    }
                                    if (! empty($payload['cast_payload'])) {
                                        $service->syncCast($movie, $payload['cast_payload']);
                                    }
                                }

                                $record->update([
                                    'status' => 'available',
                                    'available_id' => $movie->id,
                                ]);

                                Notification::make()
                                    ->title('¡Película importada y pedido completado!')
                                    ->success()
                                    ->actions([
                                        Action::make('edit_movie')
                                            ->label('Editar película')
                                            ->url(MovieResource::getUrl('edit', ['record' => $movie]))
                                            ->openUrlInNewTab(),
                                    ])
                                    ->send();
                            } else {
                                $service = app(SeriesMetadataService::class);
                                $payload = $service->prepare('tmdb', (string) $record->tmdb_id);
                                $series = $service->findExistingSeries($payload);

                                if (! $series) {
                                    $series = Series::create([
                                        'title' => $payload['title'] ?? $record->title,
                                        'original_title' => $payload['original_title'] ?? null,
                                        'synopsis' => $payload['synopsis'] ?? null,
                                        'first_air_year' => $payload['first_air_year'] ?? $record->year,
                                        'tmdb_id' => $payload['tmdb_id'] ?? $record->tmdb_id,
                                        'imdb_id' => $payload['imdb_id'] ?? null,
                                        'poster_path' => $payload['poster_path'] ?? null,
                                        'backdrop_path' => $payload['backdrop_path'] ?? null,
                                        'trailer_youtube_id' => $payload['trailer_youtube_id'] ?? null,
                                        'rating_tmdb' => $payload['rating_tmdb'] ?? null,
                                        'imdb_rating' => $payload['imdb_rating'] ?? null,
                                        'status' => 'published',
                                    ]);

                                    if (! empty($payload['genre_ids'])) {
                                        $series->genres()->sync($payload['genre_ids']);
                                    }
                                    if (! empty($payload['cast_payload'])) {
                                        $service->syncCast($series, $payload['cast_payload']);
                                    }
                                    $service->syncSeasonsAndEpisodes($series);
                                }

                                $record->update([
                                    'status' => 'available',
                                    'available_id' => $series->id,
                                ]);

                                Notification::make()
                                    ->title('¡Serie importada y pedido completado!')
                                    ->success()
                                    ->actions([
                                        Action::make('edit_series')
                                            ->label('Editar serie')
                                            ->url(SeriesResource::getUrl('edit', ['record' => $series]))
                                            ->openUrlInNewTab(),
                                    ])
                                    ->send();
                            }
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Error al importar desde TMDb')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                EditAction::make()->label('Revisar'),
            ])
            ->modifyQueryUsing(fn ($query) => $query->with('user'))
            ->defaultSort('created_at', 'desc');
    }
}
