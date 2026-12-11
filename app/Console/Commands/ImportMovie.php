<?php

namespace App\Console\Commands;

use App\Models\Movie;
use App\Services\MovieMetadataService;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class ImportMovie extends Command
{
    protected $signature = 'movies:import
                            {query : Título de la película a importar}
                            {--source=imdb : Fuente de datos (imdb o tmdb)}
                            {--id= : Identificador exacto (ttXXXXXXX o id numérico de TMDB)}
                            {--featured : Marcar la película como destacada}
                            {--draft : Crear la película como borrador}';

    protected $description = 'Importa una película desde IMDb o TMDB con toda su metadata, imágenes, géneros y reparto.';

    public function handle(MovieMetadataService $metadata): int
    {
        $query = (string) $this->argument('query');
        $source = (string) $this->option('source');

        if (! in_array($source, ['imdb', 'tmdb'], true)) {
            $this->components->error('La fuente debe ser "imdb" o "tmdb".');

            return self::FAILURE;
        }

        $id = $this->option('id');

        if (! $id) {
            $candidates = $metadata->search($query);

            if ($candidates->isEmpty()) {
                $this->components->error('No se encontraron resultados para "'.$query.'".');

                return self::FAILURE;
            }

            $this->components->info('Resultados encontrados:');

            foreach ($candidates->take(10) as $candidate) {
                $this->line('  <fg=gray>['.$candidate['source'].']</> '.$candidate['title'].' ('.($candidate['year'] ?? '?').')');
            }

            $selected = $this->choice('¿Cuál importar?', $candidates->keys()->all(), 0);
            $id = $candidates[$selected]['id'];
        }

        $this->components->task('Descargando metadata de '.strtoupper($source).'…', function () use ($metadata, $source, $id) {
            $this->payload = $metadata->prepare($source, (string) $id);
        });

        if (empty($this->payload['title'])) {
            $this->components->error('No se pudo obtener la metadata de "'.$id.'".');

            return self::FAILURE;
        }

        $movie = Movie::updateOrCreate(
            ['imdb_id' => $this->payload['imdb_id'] ?? null],
            [
                'title' => $this->payload['title'],
                'original_title' => $this->payload['original_title'] ?? $this->payload['title'],
                'slug' => Str::slug($this->payload['title']).'-'.($this->payload['release_year'] ?? now()->year),
                'synopsis' => $this->payload['synopsis'] ?? null,
                'release_year' => $this->payload['release_year'] ?? null,
                'duration_minutes' => $this->payload['duration_minutes'] ?? null,
                'tmdb_id' => $this->payload['tmdb_id'] ?? null,
                'poster_path' => $this->payload['poster_path'] ?? null,
                'backdrop_path' => $this->payload['backdrop_path'] ?? null,
                'trailer_youtube_id' => $this->payload['trailer_youtube_id'] ?? null,
                'rating_tmdb' => $this->payload['rating_tmdb'] ?? null,
                'imdb_rating' => $this->payload['imdb_rating'] ?? null,
                'is_featured' => (bool) $this->option('featured'),
                'status' => $this->option('draft') ? 'draft' : 'published',
            ]
        );

        $metadata->applyTo($movie, $this->payload);
        $movie->save();

        $this->components->info('Película importada: '.$movie->title.' (#'.$movie->id.')');
        $this->components->twoColumnDetail('IMDb', $movie->imdb_id ?? '—');
        $this->components->twoColumnDetail('TMDB', $movie->tmdb_id ?? '—');
        $this->components->twoColumnDetail('Géneros', $movie->genres->pluck('name')->implode(', ') ?: '—');
        $this->components->twoColumnDetail('Reparto', $movie->actors->pluck('name')->take(5)->implode(', ') ?: '—');

        return self::SUCCESS;
    }

    protected array $payload = [];
}
