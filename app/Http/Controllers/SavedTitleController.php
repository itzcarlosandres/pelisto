<?php

namespace App\Http\Controllers;

use App\Services\MediaCatalog;
use App\Services\RecommendationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SavedTitleController extends Controller
{
    public function store(Request $request, string $type, int $media, RecommendationService $recommendations): JsonResponse|RedirectResponse
    {
        MediaCatalog::query($type)->findOrFail($media);
        $request->user()->savedTitles()->firstOrCreate(['media_type' => $type, 'media_id' => $media]);
        $recommendations->forget($request->user());

        return $request->expectsJson() ? response()->json(['saved' => true, 'message' => 'Guardado en Mi lista.']) : back()->with('status', 'Guardado en Mi lista.');
    }

    public function destroy(Request $request, string $type, int $media, RecommendationService $recommendations): JsonResponse|RedirectResponse
    {
        abort_unless(in_array($type, ['movie', 'series'], true), 404);
        $request->user()->savedTitles()->where('media_type', $type)->where('media_id', $media)->delete();
        $recommendations->forget($request->user());

        return $request->expectsJson() ? response()->json(['saved' => false, 'message' => 'Quitado de Mi lista.']) : back()->with('status', 'Quitado de Mi lista.');
    }
}
