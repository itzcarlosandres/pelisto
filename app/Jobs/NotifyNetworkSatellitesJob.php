<?php

namespace App\Jobs;

use App\Models\NetworkSite;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Throwable;

class NotifyNetworkSatellitesJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 30;

    public function handle(): void
    {
        $satellites = NetworkSite::active()->get();

        foreach ($satellites as $satellite) {
            $url = rtrim($satellite->url, '/').'/api/v1/network/webhook';
            $hub = rtrim(url('/'), '/');
            $timestamp = (string) now()->timestamp;
            $signature = hash_hmac('sha256', $hub.'|'.$timestamp, (string) $satellite->token_hash);

            try {
                Http::timeout(5)
                    ->withHeaders([
                        'X-Network-Timestamp' => $timestamp,
                        'X-Network-Signature' => $signature,
                    ])
                    ->post($url, [
                        'hub' => $hub,
                        'event' => 'catalog.updated',
                    ]);
            } catch (Throwable) {
                // Los satélites tienen respaldo automático por cron cada 5 minutos
            }
        }
    }
}
