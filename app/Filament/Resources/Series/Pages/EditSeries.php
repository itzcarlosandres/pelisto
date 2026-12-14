<?php

namespace App\Filament\Resources\Series\Pages;

use App\Filament\Resources\Series\SeriesResource;
use App\Models\Series;
use App\Services\DeepSeekService;
use App\Services\SeriesMetadataService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;

class EditSeries extends EditRecord
{
    protected static string $resource = SeriesResource::class;

    protected Width|string|null $maxContentWidth = Width::Full;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('view_public')
                ->label('Ver serie')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->url(fn (): string => route('series.show', $this->record))
                ->openUrlInNewTab(),
            Action::make('enrich_ai')
                ->label('Generar con DeepSeek')
                ->icon('heroicon-o-sparkles')
                ->color('info')
                ->visible(fn (): bool => app(DeepSeekService::class)->isConfigured())
                ->requiresConfirmation()
                ->modalHeading('¿Generar contenido SEO con DeepSeek?')
                ->modalDescription('Se generará una sinopsis original, texto editorial con enlaces internos y metadatos SEO.')
                ->action(function (Series $record): void {
                    try {
                        app(DeepSeekService::class)->enrich($record, true);
                        $this->refreshFormData(['synopsis', 'editorial_content', 'seo_title', 'seo_description']);

                        Notification::make()
                            ->title('Contenido generado con DeepSeek')
                            ->success()
                            ->send();
                    } catch (\Throwable $e) {
                        Notification::make()
                            ->title('Error al generar con DeepSeek')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
            Action::make('sync_seasons')
                ->label('Sincronizar episodios')
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('info')
                ->visible(fn (Series $record): bool => ! empty($record->tmdb_id) || ! empty($record->imdb_id))
                ->requiresConfirmation()
                ->modalHeading('¿Sincronizar temporadas y capítulos?')
                ->modalDescription('Se actualizarán las temporadas y capítulos con títulos y descripciones en español.')
                ->action(function (Series $record): void {
                    try {
                        $metadataService = app(SeriesMetadataService::class);
                        $metadataService->syncSeasonsAndEpisodes($record, true);

                        Notification::make()
                            ->title('¡Temporadas y capítulos sincronizados en español!')
                            ->success()
                            ->send();
                    } catch (\Throwable $e) {
                        Notification::make()
                            ->title('Error al sincronizar')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),

            DeleteAction::make(),
        ];
    }
}
