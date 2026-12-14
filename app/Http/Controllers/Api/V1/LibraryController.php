<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ContentRequest;
use App\Models\Movie;
use App\Models\Series;
use App\Services\AdminNotificationService;
use App\Services\MediaCatalog;
use App\Services\TmdbService;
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
            ->get(['id', 'title', 'type', 'year', 'tmdb_id', 'poster_path', 'note', 'status', 'available_id', 'created_at'])
            ->map(function (ContentRequest $item): array {
                $availableSlug = null;
                if ($item->status === 'available' && $item->available_id) {
                    $availableSlug = MediaCatalog::query($item->type)->whereKey($item->available_id)->value('slug');
                }

                return [
                    'id' => $item->id,
                    'title' => $item->title,
                    'type' => $item->type,
                    'year' => $item->year,
                    'tmdb_id' => $item->tmdb_id,
                    'poster_path' => $item->poster_path,
                    'note' => $item->note,
                    'status' => $item->status,
                    'available_slug' => $availableSlug,
                    'created_at' => $item->created_at?->toIso8601String(),
                ];
            });

        return response()->json(['items' => $requests]);
    }

    public function searchRequests(Request $request, TmdbService $tmdb): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:movie,series'],
            'q' => ['required', 'string', 'min:2', 'max:120'],
        ]);

        try {
            $results = $data['type'] === 'movie'
                ? $tmdb->searchMovies($data['q'])
                : $tmdb->searchTv($data['q']);

            $published = MediaCatalog::query($data['type'])
                ->whereIn('tmdb_id', array_column($results, 'id'))
                ->get()
                ->keyBy('tmdb_id');

            $activeRequests = $request->user()
                ->contentRequests()
                ->where('type', $data['type'])
                ->whereIn('status', ['pending', 'reviewing'])
                ->get(['tmdb_id', 'title', 'status'])
                ->keyBy(fn (ContentRequest $req): string => $req->tmdb_id ? 'tmdb:'.$req->tmdb_id : 'title:'.strtolower(trim($req->title)));

            $items = collect($results)->take(12)->map(function (array $item) use ($published, $activeRequests, $data): array {
                $media = $published->get($item['id']);
                $title = (string) ($item['title'] ?? $item['name'] ?? '');
                $existingRequest = $activeRequests->get('tmdb:'.$item['id'])
                    ?? $activeRequests->get('title:'.strtolower(trim($title)));

                return [
                    'tmdb_id' => $item['id'],
                    'type' => $data['type'],
                    'title' => $title,
                    'year' => substr($item['release_date'] ?? $item['first_air_date'] ?? '', 0, 4) ?: null,
                    'poster_path' => $item['poster_path'] ?? null,
                    'poster_url' => ! empty($item['poster_path'])
                        ? rtrim((string) config('services.tmdb.image_base_url'), '/').'/w342'.$item['poster_path']
                        : null,
                    'available_slug' => $media?->slug,
                    'already_requested' => $existingRequest !== null,
                    'request_status' => $existingRequest?->status,
                ];
            })->values();

            return response()->json(['results' => $items]);
        } catch (\Throwable) {
            return response()->json(['results' => []]);
        }
    }

    public function storeRequest(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'type' => ['required', 'in:movie,series'],
            'year' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'tmdb_id' => ['nullable', 'integer'],
            'poster_path' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $year = isset($data['year']) ? (int) $data['year'] : null;
        $tmdbId = isset($data['tmdb_id']) ? (int) $data['tmdb_id'] : null;
        $key = ContentRequest::identity($data['type'], $data['title'], $year, $tmdbId);

        $created = $request->user()->contentRequests()->firstOrCreate(
            ['active_key' => $key],
            [
                'type' => $data['type'],
                'title' => $data['title'],
                'year' => $year,
                'tmdb_id' => $tmdbId,
                'poster_path' => $data['poster_path'] ?? null,
                'note' => $data['note'] ?? null,
                'status' => 'pending',
            ]
        );

        if ($created->wasRecentlyCreated) {
            AdminNotificationService::notifyNewRequest($created);
        }

        return response()->json(['item' => $created], 201);
    }
}
