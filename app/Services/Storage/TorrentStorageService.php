<?php

namespace App\Services\Storage;

use App\Services\TorrentParserService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class TorrentStorageService
{
    public function __construct(
        protected TorrentParserService $torrentParser
    ) {}

    /**
     * Genera un nombre de archivo .torrent limpio con la marca del portal (PeliculasTorrent).
     */
    public function generateBrandedFilename(string $title, ?string $quality = null, ?string $originalUrl = null): string
    {
        $brand = 'PeliculasTorrent';

        // 1. Si existe URL original y termina en .torrent, intentar limpiar su nombre base
        if ($originalUrl) {
            $parsedPath = parse_url($originalUrl, PHP_URL_PATH);
            if ($parsedPath && preg_match('/\.torrent$/i', $parsedPath)) {
                $basename = urldecode(basename($parsedPath));

                // Quitar extensión .torrent y .zip si las tuviera
                $clean = preg_replace('/\.torrent$/i', '', $basename);
                $clean = preg_replace('/\.zip$/i', '', $clean);

                // Quitar marcas de terceros entre corchetes o paréntesis
                $clean = preg_replace('/\[[^\]]*(dontorrent|mejortorrent|torrentmac|macbb|pichodescargas)[^\]]*\]/i', '', $clean);
                $clean = preg_replace('/\([^\)]*(dontorrent|mejortorrent|torrentmac|macbb|pichodescargas)[^\)]*\)/i', '', $clean);
                $clean = preg_replace('/[_\.\-\s]*(dontorrent(\.[a-z]+)?|mejortorrent(\.[a-z]+)?|pichodescargas)[_\.\-\s]*/i', '_', $clean);

                // Quitar corchetes y paréntesis vacíos
                $clean = preg_replace('/[\[\]\(\)\{\}]+/', '', $clean);
                $clean = trim(preg_replace('/[_\s]+/', '_', $clean), '_');

                if (! empty($clean) && strlen($clean) > 3 && ! preg_match('/^(descargar|download|index)(\.php)?$/i', $clean)) {
                    return "{$brand}_{$clean}.torrent";
                }
            }
        }

        // 2. Generación limpia a partir del título y calidad
        $cleanTitle = preg_replace('/[^\w\.\-]+/u', '_', trim($title));
        $cleanTitle = trim(preg_replace('/_+/', '_', $cleanTitle), '_');

        $parts = [$brand, $cleanTitle];
        if (! empty($quality)) {
            $cleanQuality = preg_replace('/[^\w\.\-]+/u', '_', trim($quality));
            $cleanQuality = trim(preg_replace('/_+/', '_', $cleanQuality), '_');
            if (! str_contains(strtolower($cleanTitle), strtolower($cleanQuality))) {
                $parts[] = $cleanQuality;
            }
        }

        return implode('_', $parts).'.torrent';
    }

    /**
     * Guarda el archivo .torrent en el disco público y extrae automáticamente su info hash, tamaño y magnet link.
     *
     * @return array{path: string, full_path: string, filename: string, info_hash: ?string, file_size: ?string, file_size_bytes: ?int, magnet_link: ?string}|null
     */
    public function storeTorrent(string $binaryContent, string $title, ?string $quality = null, ?string $originalUrl = null): ?array
    {
        if (strlen($binaryContent) < 50) {
            Log::warning("TorrentStorageService: Contenido binario muy corto para {$title}");

            return null;
        }

        try {
            $filename = $this->generateBrandedFilename($title, $quality, $originalUrl);
            $relativePath = "torrents/{$filename}";

            // Asegurar directorio y guardar en storage/app/public/torrents/
            Storage::disk('public')->put($relativePath, $binaryContent);
            $fullPath = Storage::disk('public')->path($relativePath);

            // Analizar archivo .torrent para extraer metadatos reales
            $infoHash = null;
            $fileSize = null;
            $fileSizeBytes = null;
            $magnetLink = null;

            try {
                $parsed = $this->torrentParser->parse($fullPath);
                $infoHash = $parsed['info_hash'] ?? null;
                $fileSize = $parsed['file_size'] ?? null;
                $fileSizeBytes = $parsed['file_size_bytes'] ?? null;
                $magnetLink = $parsed['magnet_link'] ?? null;
            } catch (\Throwable $parseEx) {
                Log::warning("TorrentStorageService: No se pudo parsear el torrent {$filename}: {$parseEx->getMessage()}");
            }

            return [
                'path' => $relativePath,
                'full_path' => $fullPath,
                'filename' => $filename,
                'info_hash' => $infoHash,
                'file_size' => $fileSize,
                'file_size_bytes' => $fileSizeBytes,
                'magnet_link' => $magnetLink,
            ];
        } catch (\Throwable $e) {
            Log::error("TorrentStorageService: Excepción al guardar torrent {$title}: {$e->getMessage()}");

            return null;
        }
    }
}
