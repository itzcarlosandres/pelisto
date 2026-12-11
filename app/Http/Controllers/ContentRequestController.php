<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContentRequest;
use App\Models\ContentRequest;
use App\Services\AdminNotificationService;
use App\Services\MediaCatalog;
use App\Services\TmdbService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class ContentRequestController extends Controller
{
    public function create(): View
    {
        return view('account.request-form');
    }

    public function search(Request $request, TmdbService $tmdb): JsonResponse
    {
        $data = $request->validate(['type' => ['required', 'in:movie,series'], 'q' => ['required', 'string', 'min:2', 'max:120']]);
        try {
            $results = $data['type'] === 'movie' ? $tmdb->searchMovies($data['q']) : $tmdb->searchTv($data['q']);
            $published = MediaCatalog::query($data['type'])->whereIn('tmdb_id', array_column($results, 'id'))->get()->keyBy('tmdb_id');
            $items = collect($results)->take(12)->map(function (array $item) use ($published): array {
                $media = $published->get($item['id']);

                return ['id' => $item['id'], 'title' => $item['title'] ?? $item['name'] ?? '', 'year' => substr($item['release_date'] ?? $item['first_air_date'] ?? '', 0, 4), 'poster' => ! empty($item['poster_path']) ? rtrim(config('services.tmdb.image_base_url'), '/').'/w185'.$item['poster_path'] : null, 'available' => $media ? MediaCatalog::url($media) : null];
            });

            return response()->json(['results' => $items]);
        } catch (\Throwable $exception) {
            Log::warning('La consulta TMDB de pedidos no está disponible.');

            return response()->json(['message' => 'No se pudo consultar TMDB. Puedes enviar el pedido manualmente.'], 503);
        }
    }

    public function store(StoreContentRequest $request, TmdbService $tmdb): RedirectResponse
    {
        $data = $request->validated();
        $data['poster_path'] = null;
        if (! empty($data['tmdb_id'])) {
            try {
                $details = $data['type'] === 'movie' ? $tmdb->getMovieDetails((int) $data['tmdb_id']) : $tmdb->getTvDetails((int) $data['tmdb_id']);
                if (empty($details['id']) || (int) $details['id'] !== (int) $data['tmdb_id']) {
                    throw new \RuntimeException('TMDB no devolvió el título seleccionado.');
                }
                $data['title'] = $details['title'] ?? $details['name'];
                $data['year'] = substr($details['release_date'] ?? $details['first_air_date'] ?? '', 0, 4) ?: null;
                $data['poster_path'] = $details['poster_path'] ?? null;
            } catch (\Throwable $exception) {
                Log::warning('No se pudo confirmar el título TMDB de un pedido.');

                return back()->withInput()->withErrors(['tmdb_id' => 'No pudimos confirmar la selección. Usa «Continuar manualmente» para enviar el pedido.']);
            }
            $existing = MediaCatalog::query($data['type'])->where('tmdb_id', $data['tmdb_id'])->first();
            if ($existing) {
                return redirect(MediaCatalog::url($existing))->with('status', 'Este título ya está disponible en el catálogo.');
            }
        }
        $key = ContentRequest::identity($data['type'], $data['title'], ! empty($data['year']) ? (int) $data['year'] : null, ! empty($data['tmdb_id']) ? (int) $data['tmdb_id'] : null);
        $entry = DB::transaction(function () use ($request, $data, $key): ContentRequest {
            $request->user()->newQuery()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $sameTitle = $request->user()->contentRequests()->where('type', $data['type'])->whereIn('status', ['pending', 'reviewing'])->get()->first(fn (ContentRequest $entry): bool => ContentRequest::identity($entry->type, $entry->title, $entry->year, null) === ContentRequest::identity($data['type'], $data['title'], ! empty($data['year']) ? (int) $data['year'] : null, null));
            if ($sameTitle) {
                return $sameTitle;
            }

            return $request->user()->contentRequests()->firstOrCreate(['active_key' => $key], [...$data, 'status' => 'pending']);
        });

        if ($entry->wasRecentlyCreated) {
            AdminNotificationService::notifyNewRequest($entry);
        }

        return redirect()->route('account.requests')->with('status', $entry->wasRecentlyCreated ? 'Pedido enviado. Podrás seguir su estado aquí.' : 'Ya tienes un pedido activo para este título.');
    }
}
