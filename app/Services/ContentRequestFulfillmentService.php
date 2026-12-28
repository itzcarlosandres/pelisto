<?php

namespace App\Services;

use App\Models\ContentRequest;
use App\Models\Movie;
use App\Models\Series;
use App\Notifications\ContentRequestAvailableNotification;
use Illuminate\Support\Str;

class ContentRequestFulfillmentService
{
    public function fulfillForMedia(Movie|Series $media): int
    {
        if (! MediaCatalog::isPublic($media)) {
            return 0;
        }

        $type = $media instanceof Series ? 'series' : 'movie';
        $normalizedTitle = $this->normalizeTitle((string) $media->title);
        $normalizedOriginal = $this->normalizeTitle((string) ($media->original_title ?? ''));
        $mediaYear = $media instanceof Series ? $media->first_air_year : $media->release_year;

        $candidates = ContentRequest::query()
            ->with('user')
            ->where('type', $type)
            ->whereIn('status', ['pending', 'reviewing'])
            ->get();

        $fulfilled = 0;

        foreach ($candidates as $contentRequest) {
            if (! $this->matches($contentRequest, $media, $normalizedTitle, $normalizedOriginal, $mediaYear)) {
                continue;
            }

            $contentRequest->status = 'available';
            $contentRequest->available_id = $media->id;
            if (blank($contentRequest->admin_reply)) {
                $contentRequest->admin_reply = '¡Tu pedido ya está publicado y disponible en el catálogo!';
            }
            $contentRequest->save();

            if ($contentRequest->user) {
                $contentRequest->user->notify(new ContentRequestAvailableNotification($contentRequest, $media));
            }

            $fulfilled++;
        }

        return $fulfilled;
    }

    private function matches(
        ContentRequest $request,
        Movie|Series $media,
        string $normalizedTitle,
        string $normalizedOriginal,
        ?int $mediaYear
    ): bool {
        if ($request->tmdb_id && $media->tmdb_id && (int) $request->tmdb_id === (int) $media->tmdb_id) {
            return true;
        }

        $reqTitle = $this->normalizeTitle((string) $request->title);
        if ($reqTitle === '') {
            return false;
        }

        $titleMatches = $reqTitle === $normalizedTitle
            || ($normalizedOriginal !== '' && $reqTitle === $normalizedOriginal);

        if (! $titleMatches) {
            return false;
        }

        if ($request->year && $mediaYear && abs((int) $request->year - (int) $mediaYear) > 1) {
            return false;
        }

        return true;
    }

    private function normalizeTitle(string $title): string
    {
        return Str::lower(Str::ascii(Str::squish($title)));
    }
}
