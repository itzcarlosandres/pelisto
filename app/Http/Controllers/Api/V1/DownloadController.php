<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Torrent;
use App\Services\DownloadQuotaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
            'torrent_file_url' => $torrent->torrent_file_path ? route('downloads.file', $torrent) : null,
            'quota' => $updatedQuota,
        ]);
    }
}
