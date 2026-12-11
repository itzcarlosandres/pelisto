<?php

namespace App\Console\Commands;

use App\Models\Episode;
use App\Models\Season;
use App\Models\Series;
use App\Services\TranslationService;
use Illuminate\Console\Command;

class TranslateSeriesDescriptions extends Command
{
    protected $signature = 'series:translate
                            {--id= : ID específico de la serie a traducir}
                            {--force : Forzar retraducción incluso si parece español}';

    protected $description = 'Traduce las sinopsis, títulos y descripciones de episodios de series al español.';

    public function handle(TranslationService $translator): int
    {
        $id = $this->option('id');
        $force = (bool) $this->option('force');

        $query = Series::query();
        if ($id) {
            $query->where('id', $id);
        }

        $seriesList = $query->get();

        if ($seriesList->isEmpty()) {
            $this->components->info('No hay series para procesar.');

            return self::SUCCESS;
        }

        $this->components->info("Procesando {$seriesList->count()} series...");

        foreach ($seriesList as $series) {
            $this->line("<fg=cyan>Serie:</> {$series->title} (#{$series->id})");

            // Traducir sinopsis si está en inglés o con --force
            if (! empty($series->synopsis) && ($force || ! $translator->isLikelySpanish($series->synopsis))) {
                $this->components->task('  Traduciendo sinopsis...', function () use ($series, $translator) {
                    $series->synopsis = $translator->toSpanish($series->synopsis);
                    $series->save();

                    return true;
                });
            }

            // Traducir temporadas
            $seasons = Season::where('series_id', $series->id)->get();
            foreach ($seasons as $season) {
                $dirty = false;
                if (! empty($season->overview) && ($force || ! $translator->isLikelySpanish($season->overview))) {
                    $season->overview = $translator->toSpanish($season->overview);
                    $dirty = true;
                }

                if (str_starts_with(strtolower($season->name), 'season ')) {
                    $season->name = 'Temporada '.substr($season->name, 7);
                    $dirty = true;
                }

                if ($dirty) {
                    $season->save();
                }
            }

            // Traducir episodios
            $episodes = Episode::where('series_id', $series->id)->get();
            if ($episodes->isNotEmpty()) {
                $this->output->progressStart($episodes->count());

                foreach ($episodes as $episode) {
                    $dirty = false;

                    // Traducir nombre del episodio (ej: "Pilot" -> "Piloto")
                    if (! empty($episode->name) && ($force || ! $translator->isLikelySpanish($episode->name))) {
                        $translatedName = $translator->toSpanish($episode->name);
                        if (! empty($translatedName) && $translatedName !== $episode->name) {
                            $episode->name = $translatedName;
                            $dirty = true;
                        }
                    }

                    // Traducir descripción del episodio
                    if (! empty($episode->overview) && ($force || ! $translator->isLikelySpanish($episode->overview))) {
                        $translatedOverview = $translator->toSpanish($episode->overview);
                        if (! empty($translatedOverview) && $translatedOverview !== $episode->overview) {
                            $episode->overview = $translatedOverview;
                            $dirty = true;
                        }
                    }

                    if ($dirty) {
                        $episode->save();
                    }

                    $this->output->progressAdvance();
                }

                $this->output->progressFinish();
            }

            $this->components->info("  ✓ Serie «{$series->title}» actualizada con éxito.");
        }

        $this->components->info('Traducción completada para todas las series.');

        return self::SUCCESS;
    }
}
