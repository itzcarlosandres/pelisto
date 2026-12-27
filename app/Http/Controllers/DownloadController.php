<?php

namespace App\Http\Controllers;

use App\Models\Movie;
use App\Models\Series;
use App\Models\Torrent;
use App\Services\DownloadQuotaService;
use App\Services\HotTitleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DownloadController extends Controller
{
    public function movie(Request $request, Movie $movie, DownloadQuotaService $quotaService): View
    {
        abort_unless($movie->status === 'published', 404);

        return view('downloads.show', [
            'item' => $movie,
            'torrents' => $movie->torrents()->publiclyAvailable()->orderBy('id')->get(),
            'downloadLinks' => $movie->activeDownloadLinks()->get(),
            'backUrl' => route('movie.show', $movie),
            'context' => 'Película · '.$movie->release_year,
            'quota' => $quotaService->status($request, $request->user()),
        ]);
    }

    public function series(Request $request, Series $series, DownloadQuotaService $quotaService): View
    {
        abort_unless(in_array($series->status, ['published', 'returning', 'ended'], true), 404);
        $request->validate(['temporada' => ['nullable', 'integer', 'min:1'], 'capitulo' => ['nullable', 'integer', 'min:1']]);
        $season = $request->filled('temporada') ? $series->seasons()->findOrFail($request->integer('temporada')) : null;
        $episode = $request->filled('capitulo') ? $series->episodes()->with('season')->findOrFail($request->integer('capitulo')) : null;
        abort_if($episode && ! $episode->season, 404);
        abort_if($episode && $season && $episode->season_id !== $season->id, 404);
        $query = $series->torrents()->publiclyAvailable()->with(['season', 'episode.season'])->orderBy('season_id')->orderBy('episode_id')->orderBy('id');
        $context = 'Serie · '.$series->first_air_year;
        if ($episode) {
            $query->where('episode_id', $episode->id);
            $context = 'Temporada '.$episode->season->season_number.' · Capítulo '.$episode->episode_number.' — '.$episode->name;
        } elseif ($season) {
            $query->where('season_id', $season->id)->whereNull('episode_id');
            $context = 'Temporada '.$season->season_number.' completa';
        }

        $downloadLinks = $episode ? $episode->activeDownloadLinks()->get() : collect();

        return view('downloads.show', [
            'item' => $series,
            'torrents' => $query->get(),
            'downloadLinks' => $downloadLinks,
            'backUrl' => route('series.show', $series).'#episodios',
            'context' => $context,
            'quota' => $quotaService->status($request, $request->user()),
        ]);
    }

    public function file(Request $request, Torrent $torrent, DownloadQuotaService $quotaService): StreamedResponse|RedirectResponse
    {
        abort_unless($torrent->isPubliclyAvailable(), 404);

        $quota = $quotaService->status($request, $request->user());
        if (! $quota['allowed']) {
            $target = $quota['requires_login']
                ? route('login', ['return' => url()->previous()])
                : route('membership.index');

            return redirect()->to($target)->with('error', $quotaService->blockedMessage($quota));
        }

        $path = $torrent->torrent_file_path;
        abort_unless(is_string($path) && str_starts_with($path, 'torrents/') && ! str_contains($path, '..') && ! str_contains($path, '\\'), 404);

        $disk = null;
        if (Storage::disk('public')->exists($path)) {
            $disk = 'public';
        } elseif (Storage::disk('local')->exists($path)) {
            $disk = 'local';
        }

        abort_unless($disk !== null, 404, 'Archivo torrent no disponible.');
        $torrent->increment('downloads_count');
        app(HotTitleService::class)->evaluateTorrent($torrent);
        $quotaService->consume($request, $request->user());

        return Storage::disk($disk)->download($path, 'descarga-'.$torrent->id.'.torrent', ['Content-Type' => 'application/x-bittorrent', 'X-Robots-Tag' => 'noindex, nofollow']);
    }
}
