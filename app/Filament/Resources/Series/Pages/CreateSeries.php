<?php

namespace App\Filament\Resources\Series\Pages;

use App\Filament\Resources\Series\SeriesResource;
use App\Jobs\EnrichMediaWithAiJob;
use App\Models\Person;
use App\Models\Series;
use App\Services\DeepSeekService;
use App\Services\SeriesMetadataService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Enums\Width;

class CreateSeries extends CreateRecord
{
    protected static string $resource = SeriesResource::class;

    protected Width|string|null $maxContentWidth = Width::Full;

    protected ?array $pendingCastPayload = null;

    protected bool $shouldSyncSeasons = true;

    public function getTitle(): string
    {
        return 'Crear Serie de TV';
    }

    public function getSubheading(): ?string
    {
        return 'Completa los datos de la serie o utiliza el autocompletado inteligente para importar información, temporadas y capítulos desde TMDb.';
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (! empty($data['cast_payload'])) {
            $payload = json_decode((string) $data['cast_payload'], true);
            $this->pendingCastPayload = is_array($payload) ? $payload : null;
        }

        $this->shouldSyncSeasons = (bool) ($data['auto_sync_seasons'] ?? true);

        unset($data['cast_payload'], $data['auto_sync_seasons']);

        return $data;
    }

    protected function afterCreate(): void
    {
        /** @var Series $series */
        $series = $this->record;

        if ($series->ai_enriched_at === null && app(DeepSeekService::class)->shouldAutoEnrich()) {
            EnrichMediaWithAiJob::dispatch('series', $series->id);
        }

        // Sincronizar reparto y creadores si vienen en la carga útil
        if ($this->pendingCastPayload) {
            $pivot = [];

            foreach ($this->pendingCastPayload['cast'] ?? [] as $actor) {
                $person = Person::firstOrCreate(
                    ['name' => $actor['name']]
                );
                $pivot[$person->id] = ['role' => 'actor', 'character_name' => $actor['character'] ?? null];
            }

            foreach ($this->pendingCastPayload['creators'] ?? [] as $creator) {
                $person = Person::firstOrCreate(
                    ['name' => $creator['name']]
                );
                $pivot[$person->id] = ['role' => 'creator', 'character_name' => null];
            }

            if (! empty($pivot)) {
                $series->people()->sync($pivot);
            }
        }

        // Importar automáticamente temporadas y capítulos (TMDb o Cinemeta/IMDb)
        if ($this->shouldSyncSeasons && (! empty($series->tmdb_id) || ! empty($series->imdb_id))) {
            try {
                $metadataService = app(SeriesMetadataService::class);
                $metadataService->syncSeasonsAndEpisodes($series, true);

                Notification::make()
                    ->title('¡Temporadas y capítulos importados!')
                    ->body("Se han descargado y creado las temporadas y capítulos en español para «{$series->title}».")
                    ->success()
                    ->send();
            } catch (\Throwable $e) {
                Notification::make()
                    ->title('Aviso sobre temporadas')
                    ->body('La serie se guardó, pero hubo un problema al importar episodios: '.$e->getMessage())
                    ->warning()
                    ->send();
            }
        }
    }
}
