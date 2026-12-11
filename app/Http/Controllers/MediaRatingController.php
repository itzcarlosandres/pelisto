<?php

namespace App\Http\Controllers;

use App\Services\MediaCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MediaRatingController extends Controller
{
    public function store(Request $request, string $type, int $media): JsonResponse|RedirectResponse
    {
        $item = MediaCatalog::query($type)->findOrFail($media);
        $data = $request->validate([
            'score' => ['required', 'integer', 'between:1,5'],
        ], [
            'score.required' => 'Elige una valoración.',
            'score.between' => 'La valoración debe estar entre 1 y 5 estrellas.',
        ]);

        $rating = $request->user()->mediaRatings()->updateOrCreate(
            ['media_type' => $type, 'media_id' => $item->id],
            ['score' => $data['score']],
        );

        $summary = $item->ratings()
            ->selectRaw('COUNT(*) as ratings_count, AVG(score) as ratings_average')
            ->first();

        $payload = [
            'score' => $rating->score,
            'average' => round((float) $summary->ratings_average, 1),
            'count' => (int) $summary->ratings_count,
            'message' => 'Tu valoración se guardó.',
        ];

        if ($request->expectsJson()) {
            return response()->json($payload);
        }

        return back()->with('status', $payload['message']);
    }
}
