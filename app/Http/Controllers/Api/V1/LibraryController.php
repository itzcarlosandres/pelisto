<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ContentRequest;
use App\Models\Movie;
use App\Models\Series;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LibraryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $entries = $request->user()
            ->savedTitles()
            ->with('media')
            ->latest()
            ->get()
            ->map(function ($saved): ?array {
                $media = $saved->media;
                if (! $media) {
                    return null;
                }

                return [
                    'id' => $media->id,
                    'type' => $saved->media_type,
                    'slug' => $media->slug,
                    'title' => $media->title,
                    'year' => $media instanceof Series ? $media->first_air_year : $media->release_year,
                    'poster_url' => $media->poster_url,
                    'rating' => $media->imdb_rating ?: $media->rating_tmdb,
                ];
            })
            ->filter()
            ->values();

        return response()->json(['items' => $entries]);
    }

    public function store(Request $request, string $type, int $mediaId): JsonResponse
    {
        abort_unless(in_array($type, ['movie', 'series'], true), 404);

        $model = $type === 'movie'
            ? Movie::published()->findOrFail($mediaId)
            : Series::published()->findOrFail($mediaId);

        $request->user()->savedTitles()->firstOrCreate([
            'media_type' => $type,
            'media_id' => $model->id,
        ]);

        return response()->json(['saved' => true]);
    }

    public function destroy(Request $request, string $type, int $mediaId): JsonResponse
    {
        abort_unless(in_array($type, ['movie', 'series'], true), 404);

        $request->user()->savedTitles()
            ->where('media_type', $type)
            ->where('media_id', $mediaId)
            ->delete();

        return response()->json(['saved' => false]);
    }

    public function requests(Request $request): JsonResponse
    {
        $requests = $request->user()
            ->contentRequests()
            ->latest()
            ->limit(25)
            ->get(['id', 'title', 'media_type', 'release_year', 'status', 'created_at']);

        return response()->json(['items' => $requests]);
    }

    public function storeRequest(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'media_type' => ['required', 'in:movie,series'],
            'release_year' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $created = ContentRequest::query()->create([
            'user_id' => $request->user()->id,
            'title' => $data['title'],
            'media_type' => $data['media_type'],
            'release_year' => $data['release_year'] ?? null,
            'notes' => $data['notes'] ?? null,
            'status' => 'pending',
        ]);

        return response()->json(['item' => $created], 201);
    }
}
