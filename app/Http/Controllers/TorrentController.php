<?php

namespace App\Http\Controllers;

use App\Models\Torrent;
use App\Services\AdminNotificationService;
use App\Services\SettingsService;
use Illuminate\Http\Request;

class TorrentController extends Controller
{
    public function track(Torrent $torrent)
    {
        abort_unless($torrent->isPubliclyAvailable(), 404);
        $torrent->increment('downloads_count');

        return response()->json(['ok' => true, 'downloads' => $torrent->downloads_count]);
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
