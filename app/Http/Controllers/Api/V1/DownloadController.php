<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Torrent;
use App\Services\DownloadQuotaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DownloadController extends Controller
{
    public function consume(Request $request, Torrent $torrent, DownloadQuotaService $quotaService): JsonResponse
    {
        $user = $request->user();
        $status = $quotaService->status($request, $user);

        if (! $status['allowed']) {
            return response()->json([
                'message' => $status['requires_login']
                    ? 'Inicia sesión para desbloquear descargas diarias.'
                    : 'Has alcanzado tu límite diario gratuito. Actualiza tu membresía para descargas ilimitadas.',
                'quota' => $status,
            ], 403);
        }

        $updatedQuota = $quotaService->consume($request, $user);
        $torrent->increment('downloads_count');

        return response()->json([
            'torrent_id' => $torrent->id,
            'magnet_link' => $torrent->safe_magnet_link,
            'torrent_file_url' => $torrent->torrent_file_path
                ? URL::temporarySignedRoute('api.v1.torrents.file', now()->addMinutes(15), ['torrent' => $torrent->id])
                : null,
            'quota' => $updatedQuota,
        ]);
    }

    public function file(Torrent $torrent): StreamedResponse
    {
        abort_unless($torrent->isPubliclyAvailable(), 404);

        $path = $torrent->torrent_file_path;
        abort_unless(
            is_string($path) && str_starts_with($path, 'torrents/') && ! str_contains($path, '..') && ! str_contains($path, '\\'),
            404
        );

        $disk = null;
        if (Storage::disk('public')->exists($path)) {
            $disk = 'public';
        } elseif (Storage::disk('local')->exists($path)) {
            $disk = 'local';
        }

        abort_unless($disk !== null, 404, 'Archivo torrent no disponible.');

        return Storage::disk($disk)->download($path, 'descarga-'.$torrent->id.'.torrent', [
            'Content-Type' => 'application/x-bittorrent',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }
}
