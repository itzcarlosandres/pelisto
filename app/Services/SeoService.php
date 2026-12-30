<?php

namespace App\Services;

use App\Models\Episode;
use App\Models\Franchise;
use App\Models\Movie;
use App\Models\Season;
use App\Models\Series;
use Illuminate\Support\Str;

class SeoService
{
    public function __construct(private SettingsService $settings) {}

    /** @return array<string, mixed> */
    public function metadata(Movie|Series|Season|Episode|Franchise|null $resource = null): array
    {
        $site = $this->settings->site();
        $movie = $resource instanceof Movie ? $resource : null;
        $series = $resource instanceof Series ? $resource : null;
        $season = $resource instanceof Season ? $resource : null;
        $episode = $resource instanceof Episode ? $resource : null;
        $franchise = $resource instanceof Franchise ? $resource : null;
        $item = $movie ?? $series;
        $parentSeries = $series ?? $season?->series ?? $episode?->series;
        $key = request()->routeIs('movies.index') ? 'movies' : (request()->routeIs('series.index') ? 'series' : 'home');
        $title = $site[$key.'_title'];
        $description = $site[$key.'_description'];
        $image = $this->settings->imageUrl($site['social_image']);
        $schema = null;
        if ($movie || $series) {
            $year = $movie ? $movie->release_year : $series->first_air_year;
            $title = $item->seo_title ?: strtr($site[$movie ? 'movie_template' : 'series_template'], ['{titulo}' => $item->title, '{anio}' => (string) $year, '{sitio}' => $site['name']]);
            $description = $item->seo_description ?: Str::limit(strip_tags($item->synopsis ?? ''), 160);
            $image = $this->settings->imageUrl($item->seo_image) ?: ($item->backdrop_path ? $item->backdrop_url : ($item->poster_path ? $item->poster_url : $image));
            $imdbRating = (float) ($item->imdb_rating ?? 0);
            $tmdbRating = (float) ($item->rating_tmdb ?? 0);
            $ratingValue = $imdbRating > 0 ? $imdbRating : ($tmdbRating > 0 ? $tmdbRating : null);
            $schema = array_filter([
                '@context' => 'https://schema.org', '@type' => $movie ? 'Movie' : 'TVSeries',
                'name' => $item->title, 'description' => strip_tags($item->synopsis ?? ''),
                'image' => $image, 'url' => url()->current(),
                'datePublished' => $year ? (string) $year : null,
                'genre' => $item->genres->pluck('name')->all(),
                'duration' => $movie?->duration_minutes ? 'PT'.$movie->duration_minutes.'M' : null,
                'numberOfSeasons' => $series?->number_of_seasons,
                'numberOfEpisodes' => $series?->number_of_episodes,
                'aggregateRating' => ($ratingValue !== null && $ratingValue >= 1.0 && $ratingValue <= 10.0) ? [
                    '@type' => 'AggregateRating',
                    'ratingValue' => number_format($ratingValue, 1, '.', ''),
                    'bestRating' => '10',
                    'worstRating' => '1',
                    'ratingCount' => max(1, (int) ($item->ratings_count ?? 1)),
                ] : null,
                'sameAs' => $item->imdb_id ? 'https://www.imdb.com/title/'.$item->imdb_id.'/' : null,
            ], fn ($value): bool => $value !== null && $value !== '' && $value !== []);
        }
        if ($season && $parentSeries) {
            $seasonName = $season->name ?: 'Temporada '.$season->season_number;
            $title = $seasonName.' de '.$parentSeries->title.' — '.$site['name'];
            $description = Str::limit(strip_tags($season->overview ?: $seasonName.' de '.$parentSeries->title.'.'), 160);
            $image = $season->poster_path ? $season->poster_url : $parentSeries->poster_url;
            $schema = array_filter([
                '@context' => 'https://schema.org', '@type' => 'TVSeason',
                'name' => $seasonName, 'description' => strip_tags($season->overview ?? ''),
                'image' => $image, 'url' => url()->current(),
                'seasonNumber' => $season->season_number,
                'datePublished' => $season->air_date?->toDateString(),
                'partOfSeries' => ['@type' => 'TVSeries', 'name' => $parentSeries->title, 'url' => route('series.show', $parentSeries)],
            ], fn ($value): bool => $value !== null && $value !== '' && $value !== []);
        }
        if ($episode && $season && $parentSeries) {
            $episodeName = 'Capítulo '.$episode->episode_number.': '.$episode->name;
            $title = $episodeName.' de '.$parentSeries->title.' — '.$site['name'];
            $description = Str::limit(strip_tags($episode->overview ?: $episodeName.'.'), 160);
            $image = $episode->still_path ? $episode->still_url : $parentSeries->backdrop_url;
            $schema = array_filter([
                '@context' => 'https://schema.org', '@type' => 'TVEpisode',
                'name' => $episodeName, 'description' => strip_tags($episode->overview ?? ''),
                'image' => $image, 'url' => url()->current(),
                'episodeNumber' => $episode->episode_number,
                'seasonNumber' => $season->season_number,
                'datePublished' => $episode->air_date?->toDateString(),
                'duration' => $episode->duration_minutes ? 'PT'.$episode->duration_minutes.'M' : null,
                'partOfSeason' => ['@type' => 'TVSeason', 'name' => $season->name ?: 'Temporada '.$season->season_number, 'url' => route('series.seasons.show', ['series' => $parentSeries, 'season' => $season->season_number])],
            ], fn ($value): bool => $value !== null && $value !== '' && $value !== []);
        }
        if ($franchise) {
            $franchise->loadMissing(['movies' => fn ($query) => $query->published()->orderBy('release_year')->orderBy('id')]);
            $count = $franchise->movies->count();
            $countLabel = $count === 1 ? '1 película' : "{$count} películas";
            $title = "{$franchise->name} — Saga completa ({$countLabel}) | {$site['name']}";

            $overview = trim(strip_tags((string) $franchise->overview));
            $description = mb_strlen($overview) >= 70
                ? Str::limit($overview, 158)
                : "Explora las {$countLabel} de {$franchise->name} en orden cronológico. Consulta sinopsis, reparto, valoraciones y opciones disponibles en {$site['name']}.";

            $firstMovie = $franchise->movies->first();
            $image = $franchise->backdrop_path
                ? $franchise->backdrop_url
                : ($franchise->poster_path
                    ? $franchise->poster_url
                    : ($firstMovie?->backdrop_path ? $firstMovie->backdrop_url : ($firstMovie?->poster_path ? $firstMovie->poster_url : $image)));

            $schema = [
                '@context' => 'https://schema.org',
                '@type' => 'CollectionPage',
                'name' => $franchise->name,
                'description' => $description,
                'url' => url()->current(),
                'image' => $image,
                'mainEntity' => [
                    '@type' => 'ItemList',
                    'numberOfItems' => $count,
                    'itemListElement' => $franchise->movies->values()->map(fn (Movie $sagaMovie, int $index): array => [
                        '@type' => 'ListItem',
                        'position' => $index + 1,
                        'name' => $sagaMovie->title,
                        'url' => route('movie.show', $sagaMovie),
                    ])->all(),
                ],
            ];
        } elseif (request()->routeIs('collections.index')) {
            $title = "Colecciones y Sagas de Películas Completas — {$site['name']}";
            $description = "Explora todas las sagas y colecciones completas de películas en {$site['name']}. Franquicias ordenadas cronológicamente con sinopsis, reparto y calidades disponibles.";
            $schema = [
                '@context' => 'https://schema.org',
                '@type' => 'CollectionPage',
                'name' => $title,
                'description' => $description,
                'url' => url()->current(),
            ];
        }
        if ($schema === null && request()->routeIs('home')) {
            $schema = [
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                'name' => $site['name'],
                'url' => url('/'),
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => route('movies.index').'?q={search_term_string}',
                    'query-input' => 'required name=search_term_string',
                ],
            ];
        }
        $filtered = request()->hasAny(['q', 'genre', 'quality', 'year', 'language', 'sort']);
        $indexable = $this->settings->indexable() && ! $filtered;
        if (request()->routeIs('downloads.*')) {
            $indexable = false;
            $schema = null;
            $title = $site['downloads_title'].' — '.($movie?->title ?? $series?->title ?? $site['name']);
            $description = (string) ($site['downloads_instructions'] ?? '');
        }
        $canonical = url()->current();
        if ($season && $parentSeries) {
            $seasonCount = $parentSeries->relationLoaded('seasons')
                ? $parentSeries->seasons->count()
                : $parentSeries->seasons()->count();
            if ($seasonCount <= 1) {
                $canonical = route('series.show', $parentSeries);
            }
        }
        if (request()->routeIs('discover')) {
            $title = 'Descubrir películas y series — '.$site['name'];
            $description = 'Explora estrenos recientes, tendencias y recomendaciones de películas y series en '.$site['name'].'.';
        }
        if (request()->routeIs('documentales.index')) {
            $title = 'Catálogo de Documentales — '.$site['name'];
            $description = 'Explora documentales y docuseries en HD y 4K disponibles para descargar en '.$site['name'].'.';
        }
        if (request()->routeIs('membership.*')) {
            $title = 'Membresía — '.$site['name'];
            $description = 'Hazte miembro de '.$site['name'].': enlaces de descarga directa, insignia y prioridad en tus pedidos de contenido.';
        }
        if (request()->routeIs('launcher.*')) {
            $title = 'Launcher oficial para Windows — '.$site['name'];
            $description = 'Descarga la app de escritorio de '.$site['name'].' para Windows con motor torrent integrado, buscador Ctrl+K y avisos de estrenos.';
        }
        if (request()->routeIs('account.*', 'login', 'register', 'password.*')) {
            $indexable = false;
            $schema = null;
            $title = 'Mi cuenta — '.$site['name'];
            $description = 'Tu lista, tus comentarios y tus pedidos en '.$site['name'];
        }
        if (! $item && (int) request('page', 1) > 1) {
            $canonical .= '?page='.(int) request('page');
        }

        return compact('title', 'description', 'image', 'schema', 'canonical', 'indexable');
    }
}
