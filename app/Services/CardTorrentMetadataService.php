<?php

namespace App\Services;

use App\Models\Language;
use App\Models\Series;
use App\Models\Torrent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class CardTorrentMetadataService
{
    /**
     * @param  Collection<string, Language>  $languages
     * @param  array<string, int>  $qualityPriorities
     * @return array{quality: string, size: string|null, languages: Collection<int, Language>}|null
     */
    public function for(Model $media, Collection $languages, array $qualityPriorities): ?array
    {
        if (! $media->relationLoaded('torrents')) {
            return null;
        }

        $matchingTorrents = $media->torrents
            ->filter(function (Torrent $torrent) use ($media): bool {
                if ($media instanceof Series) {
                    return $torrent->series_id === $media->id && $torrent->season_id === null && $torrent->episode_id === null;
                }

                return $torrent->movie_id === $media->id;
            })
            ->sortBy([
                fn (Torrent $torrent): int => $qualityPriorities[$torrent->quality] ?? PHP_INT_MAX,
                fn (Torrent $torrent): int => $torrent->is_verified ? 0 : 1,
                fn (Torrent $torrent): int => -$torrent->id,
            ])
            ->values();

        $torrent = $matchingTorrents->first();

        if (! $torrent) {
            return null;
        }

        $audioLanguages = $matchingTorrents
            ->pluck('audio_languages')
            ->flatten(1)
            ->map(function (mixed $code): ?string {
                if (! is_string($code)) {
                    return null;
                }

                $normalized = strtolower(trim($code));

                return match ($normalized) {
                    'lat', 'latino', 'español latino', 'espanol latino' => 'lat',
                    'cas', 'castellano', 'español', 'espanol', 'es' => 'cas',
                    'eng', 'inglés', 'ingles', 'english', 'en' => 'eng',
                    default => $normalized,
                };
            })
            ->filter(fn (?string $code): bool => $code !== null && $languages->has($code))
            ->unique()
            ->take(4)
            ->map(fn (string $code): Language => $languages->get($code))
            ->values();

        return [
            'quality' => $torrent->quality,
            'size' => $torrent->file_size ?: $this->formatBytes($torrent->file_size_bytes),
            'languages' => $audioLanguages,
        ];
    }

    private function formatBytes(?int $bytes): ?string
    {
        if (! $bytes || $bytes < 1) {
            return null;
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $index = min((int) floor(log($bytes, 1024)), count($units) - 1);

        return number_format($bytes / (1024 ** $index), $index === 0 ? 0 : 1, '.', '').' '.$units[$index];
    }
}
