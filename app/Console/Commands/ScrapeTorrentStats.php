<?php

namespace App\Console\Commands;

use App\Models\Torrent;
use Illuminate\Console\Command;

class ScrapeTorrentStats extends Command
{
    protected $signature = 'torrents:scrape-stats
                            {--tracker= : Tracker UDP concreto (host:port)}
                            {--limit=100 : Máximo de torrents a consultar por ejecución}';

    protected $description = 'Actualiza seeders/leechers de torrents consultando trackers UDP públicos.';

    /**
     * Trackers UDP públicos usados para consultar el estado de un info hash.
     */
    protected array $trackers = [
        'tracker.openbittorrent.com:6969',
        'tracker.opentrackr.org:1337',
        'open.stealth.si:80',
        'tracker.torrent.eu.org:451',
    ];

    public function handle(): int
    {
        $trackers = $this->option('tracker')
            ? [(string) $this->option('tracker')]
            : $this->trackers;

        $limit = max(1, (int) $this->option('limit'));
        $torrents = Torrent::whereNotNull('info_hash')
            ->where('updated_at', '<', now()->subHours(6))
            ->orderBy('updated_at')
            ->limit($limit)
            ->get();

        if ($torrents->isEmpty()) {
            $this->components->info('No hay torrents con info hash para consultar.');

            return self::SUCCESS;
        }

        $bar = $this->output->createProgressBar($torrents->count());
        $updated = 0;

        foreach ($torrents as $torrent) {
            $infoHash = @hex2bin($torrent->info_hash);

            if ($infoHash === false || strlen($infoHash) !== 20) {
                $bar->advance();

                continue;
            }

            foreach ($trackers as $tracker) {
                $stats = $this->udpScrape($tracker, $infoHash);

                if ($stats === null) {
                    continue;
                }

                $torrent->forceFill([
                    'seeders_count' => $stats['seeders'],
                    'leechers_count' => $stats['leechers'],
                ])->saveQuietly();
                $updated++;
                break;
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->components->info("Estadísticas actualizadas en {$updated} torrents.");

        return self::SUCCESS;
    }

    /**
     * Consulta un tracker UDP mediante el protocolo BEP 15 (scrape request).
     *
     * @return array{seeders: int, leechers: int}|null
     */
    protected function udpScrape(string $tracker, string $infoHash): ?array
    {
        [$host, $port] = array_pad(explode(':', $tracker, 2), 2, 80);

        $socket = @stream_socket_client(
            "udp://{$host}:{$port}",
            $errorCode,
            $errorMessage,
            2,
            STREAM_CLIENT_CONNECT
        );

        if (! $socket) {
            return null;
        }

        stream_set_timeout($socket, 2);

        try {
            $connectionId = $this->openConnection($socket);

            if ($connectionId === null) {
                return null;
            }

            return $this->sendScrape($socket, $connectionId, $infoHash);
        } finally {
            fclose($socket);
        }
    }

    protected function openConnection($socket): ?int
    {
        $transactionId = random_int(0, 0xFFFFFFFF);

        // Connection request: magic (8 bytes) + action 0 (4 bytes) + transaction id (4 bytes)
        $request = pack('J', 0x41727101980).pack('N', 0).pack('N', $transactionId);

        if (@fwrite($socket, $request) === false) {
            return null;
        }

        $response = $this->read($socket, 16);

        if ($response === null || strlen($response) < 16) {
            return null;
        }

        $unpacked = unpack('Naction/Ntransaction/NconnectionHi/NconnectionLo', $response);

        if (($unpacked['transaction'] ?? 0) !== $transactionId) {
            return null;
        }

        return ($unpacked['connectionHi'] << 32) | $unpacked['connectionLo'];
    }

    /**
     * @return array{seeders: int, leechers: int}|null
     */
    protected function sendScrape($socket, int $connectionId, string $infoHash): ?array
    {
        $transactionId = random_int(0, 0xFFFFFFFF);

        // Scrape request: connection id (8) + action 2 (4) + transaction id (4) + info hash (20)
        $request = pack('J', $connectionId).pack('N', 2).pack('N', $transactionId).$infoHash;

        if (@fwrite($socket, $request) === false) {
            return null;
        }

        $response = $this->read($socket, 20);

        if ($response === null || strlen($response) < 20) {
            return null;
        }

        $unpacked = unpack('Naction/Ntransaction/Nseeders/Ncompleted/Nleechers', $response);

        if (($unpacked['transaction'] ?? 0) !== $transactionId) {
            return null;
        }

        return [
            'seeders' => (int) $unpacked['seeders'],
            'leechers' => (int) $unpacked['leechers'],
        ];
    }

    protected function read($socket, int $length): ?string
    {
        $buffer = '';

        while (strlen($buffer) < $length) {
            $chunk = @fread($socket, $length - strlen($buffer));

            if ($chunk === false || $chunk === '') {
                break;
            }

            $buffer .= $chunk;
        }

        return $buffer === '' ? null : $buffer;
    }
}
