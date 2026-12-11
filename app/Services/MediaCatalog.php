<?php

namespace App\Services;

use App\Models\Movie;
use App\Models\Series;
use Illuminate\Database\Eloquent\Builder;

class MediaCatalog
{
    public static function query(string $type): Builder
    {
        abort_unless(in_array($type, ['movie', 'series'], true), 404);

        return ($type === 'movie' ? Movie::query() : Series::query())->published();
    }

    public static function url(Movie|Series $media): string
    {
        return route($media instanceof Movie ? 'movie.show' : 'series.show', $media->slug);
    }

    public static function isPublic(Movie|Series|null $item): bool
    {
        return $item && in_array($item->status, $item instanceof Movie ? ['published'] : ['published', 'returning', 'ended'], true);
    }
}
