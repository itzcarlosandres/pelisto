<?php

namespace App\Filament\Resources\Movies\Pages;

use App\Filament\Resources\Movies\MovieResource;
use App\Jobs\EnrichMediaWithAiJob;
use App\Models\Movie;
use App\Services\DeepSeekService;
use App\Services\MovieMetadataService;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Enums\Width;

class CreateMovie extends CreateRecord
{
    protected static string $resource = MovieResource::class;

    protected Width|string|null $maxContentWidth = Width::Full;

    public function getTitle(): string
    {
        return 'Crear Película';
    }

    public function getSubheading(): ?string
    {
        return 'Completa los datos de la película o utiliza el autocompletado inteligente para importar información y carátulas desde TMDb o IMDb.';
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $castPayload = $this->extractCastPayload($data);

        unset($data['cast_payload']);

        $this->pendingCastPayload = $castPayload;

        return $data;
    }

    protected function handleRecordCreation(array $data): Movie
    {
        $movie = parent::handleRecordCreation($data);

        $this->applyCastPayload($movie);

        if ($movie->ai_enriched_at === null && app(DeepSeekService::class)->shouldAutoEnrich()) {
            EnrichMediaWithAiJob::dispatch('movie', $movie->id);
        }

        return $movie;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    protected function extractCastPayload(array $data): ?array
    {
        if (empty($data['cast_payload'])) {
            return null;
        }

        $payload = json_decode((string) $data['cast_payload'], true);

        return is_array($payload) ? $payload : null;
    }

    protected function applyCastPayload(Movie $movie): void
    {
        if ($this->pendingCastPayload === null) {
            return;
        }

        app(MovieMetadataService::class)->syncCast($movie, $this->pendingCastPayload);
        $movie->save();

        $this->pendingCastPayload = null;
    }

    protected ?array $pendingCastPayload = null;
}
