<?php

namespace App\Filament\Resources\Movies\Pages;

use App\Filament\Resources\Movies\MovieResource;
use App\Models\Movie;
use App\Services\DeepSeekService;
use App\Services\MovieMetadataService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Enums\Width;
use Illuminate\Database\Eloquent\Model;

class EditMovie extends EditRecord
{
    protected static string $resource = MovieResource::class;

    protected Width|string|null $maxContentWidth = Width::Full;

    protected ?array $pendingCastPayload = null;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('view_public')
                ->label('Ver película')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->url(fn (): string => route('movie.show', $this->record))
                ->openUrlInNewTab(),
            Action::make('enrich_ai')
                ->label('Generar con DeepSeek')
                ->icon('heroicon-o-sparkles')
                ->color('info')
                ->visible(fn (): bool => app(DeepSeekService::class)->isConfigured())
                ->requiresConfirmation()
                ->modalHeading('¿Generar contenido SEO con DeepSeek?')
                ->modalDescription('Se generará una sinopsis original, texto editorial con enlaces internos y metadatos SEO.')
                ->action(function (Movie $record): void {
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
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->pendingCastPayload = ! empty($data['cast_payload'])
            ? json_decode((string) $data['cast_payload'], true)
            : null;

        unset($data['cast_payload']);

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $record = parent::handleRecordUpdate($record, $data);

        if ($this->pendingCastPayload !== null) {
            app(MovieMetadataService::class)->syncCast($record, $this->pendingCastPayload);
            $record->touch();
        }

        $this->pendingCastPayload = null;

        return $record;
    }
}
