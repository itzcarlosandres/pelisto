<?php

namespace App\Filament\Resources\Movies\Tables;

use App\Jobs\EnrichMediaWithAiJob;
use App\Models\Movie;
use App\Services\DeepSeekService;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Notifications\Notification;
use Filament\Support\Enums\FontFamily;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class MoviesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('poster_path')
                    ->label('Póster')
                    ->disk('public')
                    ->height(64)
                    ->width(44)
                    ->extraImgAttributes([
                        'class' => 'movie-table-poster shadow-md rounded-md ring-1 ring-white/10 object-cover',
                        'loading' => 'lazy',
                    ])
                    ->getStateUsing(fn (Movie $record): ?string => $record->poster_path
                        ? asset('storage/'.$record->poster_path)
                        : asset('images/no-poster.svg')),

                TextColumn::make('title')
                    ->label('Película')
                    ->searchable()
                    ->sortable()
                    ->description(function (Movie $record): ?string {
                        $meta = [];
                        if (filled($record->original_title) && $record->original_title !== $record->title) {
                            $meta[] = $record->original_title;
                        }
                        if ($record->duration_minutes) {
                            $meta[] = $record->duration_minutes.' min';
                        }

                        return ! empty($meta) ? implode(' · ', $meta) : null;
                    })
                    ->icon(fn (Movie $record): ?string => $record->is_featured ? 'heroicon-s-star' : null)
                    ->iconColor('warning')
                    ->weight('semibold')
                    ->wrap(),

                TextColumn::make('release_year')
                    ->label('Año')
                    ->sortable()
                    ->alignCenter()
                    ->fontFamily(FontFamily::Mono),

                TextColumn::make('torrents_count')
                    ->label('Archivos')
                    ->counts('torrents')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => (int) $state > 0
                        ? "{$state} ".((int) $state === 1 ? 'enlace' : 'enlaces')
                        : 'Sin enlaces')
                    ->color(fn ($state): string => (int) $state > 0 ? 'success' : 'amber')
                    ->icon(fn ($state): string => (int) $state > 0 ? 'heroicon-m-arrow-down-tray' : 'heroicon-m-exclamation-triangle')
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'published' ? 'Publicada' : 'Borrador')
                    ->color(fn (string $state): string => $state === 'published' ? 'success' : 'gray')
                    ->icon(fn (string $state): string => $state === 'published' ? 'heroicon-m-check-circle' : 'heroicon-m-pencil-square')
                    ->sortable(),

                TextColumn::make('rating_tmdb')
                    ->label('TMDb')
                    ->badge()
                    ->color('warning')
                    ->icon('heroicon-m-star')
                    ->formatStateUsing(fn ($state): string => filled($state) ? number_format((float) $state, 1) : '—')
                    ->alignCenter()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->label('Creada')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('genres')
                    ->label('Género')
                    ->relationship('genres', 'name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('release_year')
                    ->label('Año')
                    ->options(fn (): array => Movie::query()
                        ->select('release_year')
                        ->distinct()
                        ->whereNotNull('release_year')
                        ->orderByDesc('release_year')
                        ->pluck('release_year', 'release_year')
                        ->all()),

                SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        'published' => 'Publicada',
                        'draft' => 'Borrador',
                    ]),

                TernaryFilter::make('is_featured')
                    ->label('Destacada'),

                Filter::make('has_torrents')
                    ->label('Con torrents')
                    ->query(fn (Builder $query): Builder => $query->has('torrents')),
            ])
            ->recordActions([
                EditAction::make()
                    ->icon('heroicon-o-pencil-square'),

                Action::make('public')
                    ->label('Ver ficha')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->color('gray')
                    ->url(fn (Movie $record): string => route('movie.show', $record))
                    ->openUrlInNewTab(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('enrich_ai')
                        ->label('Enriquecer con IA (DeepSeek)')
                        ->icon('heroicon-o-sparkles')
                        ->color('info')
                        ->visible(fn (): bool => app(DeepSeekService::class)->isConfigured())
                        ->requiresConfirmation()
                        ->action(function (Collection $records): void {
                            $records->each(fn (Movie $movie) => EnrichMediaWithAiJob::dispatch('movie', $movie->id, true));
                            Notification::make()
                                ->title($records->count().' películas enviadas a la cola de DeepSeek')
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
