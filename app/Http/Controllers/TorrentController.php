<?php

namespace App\Http\Controllers;

use App\Models\Torrent;
use App\Services\AdminNotificationService;
use App\Services\DownloadQuotaService;
use App\Services\HotTitleService;
use App\Services\SettingsService;
use Illuminate\Http\Request;

class TorrentController extends Controller
{
    public function track(Request $request, Torrent $torrent, DownloadQuotaService $quotaService)
    {
        abort_unless($torrent->isPubliclyAvailable(), 404);

        $quota = $quotaService->status($request, $request->user());
        if (! $quota['allowed']) {
            return response()->json([
                'ok' => false,
                'requires_login' => $quota['requires_login'],
                'requires_membership' => $quota['requires_membership'],
                'message' => $quotaService->blockedMessage($quota),
                'quota' => $quota,
            ], 403);
        }

        $torrent->increment('downloads_count');
        app(HotTitleService::class)->evaluateTorrent($torrent);
        $updatedQuota = $quotaService->consume($request, $request->user());

        return response()->json([
            'ok' => true,
            'downloads' => $torrent->downloads_count,
            'quota' => $updatedQuota,
        ]);
    }

    public function report(Request $request, Torrent $torrent)
    {
        abort_unless($torrent->isPubliclyAvailable(), 404);
        abort_unless(app(SettingsService::class)->site()['downloads_allow_reports'], 403);
        $validated = $request->validate([
            'reason' => 'required|in:dead_link,fake,bad_audio,wrong_movie',
            'comment' => 'nullable|string|max:500',
        ]);

        $report = $torrent->reports()->create([
            'user_ip' => $request->ip(),
            'reason' => $validated['reason'],
            'comment' => $validated['comment'] ?? null,
            'status' => 'pending',
        ]);

        AdminNotificationService::notifyNewReport($report);

        return response()->json(['ok' => true, 'message' => 'Reporte enviado.']);
    }
}
