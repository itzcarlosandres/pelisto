<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\ImportCinecalidadMovieJob;
use App\Services\Scraper\CinecalidadClient;
use App\Services\Scraper\CinecalidadImporter;
use App\Services\Scraper\ImportTracker;
use App\Support\SafeScraperUrl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class CinecalidadApiController extends Controller
{
    public function __construct(protected CinecalidadImporter $importer) {}

    public function getMovies(Request $request): JsonResponse
    {
        $page = max(1, (int) $request->input('page', 1));
        $search = trim((string) $request->input('search', ''));

        try {
            $data = $this->importer->getMoviesCatalog($page, $search);

            return response()->json([
                'success' => true,
                'items' => $data['items'],
                'pagination' => $data['pagination'],
            ]);
        } catch (\Throwable $e) {
            Log::error("CinecalidadApiController getMovies error: {$e->getMessage()}");

            return response()->json([
                'success' => false,
                'message' => 'Error al conectar con Cinecalidad: '.$e->getMessage(),
                'items' => [],
            ], 500);
        }
    }

    public function importMovie(Request $request, ImportTracker $tracker, CinecalidadClient $client): JsonResponse
    {
        $url = trim((string) $request->input('url'));
        if (! SafeScraperUrl::isAllowed($url, $client->getBaseUrl())) {
            return response()->json(['success' => false, 'message' => 'La URL proporcionada no es válida o no pertenece a Cinecalidad.'], 422);
        }

        $trackingId = (string) Str::uuid();
        $tracker->queue($trackingId, 'cinecalidad-movie', $url);

        try {
            ImportCinecalidadMovieJob::dispatch($url, $trackingId);
        } catch (\Throwable $e) {
            $tracker->failed($trackingId, 'No se pudo encolar la importación: '.$e->getMessage());
            Log::error("CinecalidadApiController importMovie dispatch error: {$e->getMessage()}");

            return response()->json(['success' => false, 'message' => 'No se pudo encolar la importación.'], 500);
        }

        return response()->json([
            'success' => true,
            'queued' => true,
            'tracking_id' => $trackingId,
            'message' => 'Película de Cinecalidad en cola de importación.',
        ]);
    }
}
