<?php

namespace App\Services;

use App\Support\CertificateAuthority;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class LauncherReleaseService
{
    public const CACHE_KEY = 'launcher.latest_release';

    private const GITHUB_LATEST_API = 'https://api.github.com/repos/itzcarlosandres/pelismaratonlauncher/releases/latest';

    private const RELEASES_PAGE = 'https://github.com/itzcarlosandres/pelismaratonlauncher/releases';

    /** @return array{version: string, download_url: string, release_url: string, notes: string} */
    public function latest(): array
    {
        $fallbackVersion = ltrim((string) env('LAUNCHER_LATEST_VERSION', '0.1.0'), 'vV');
        $fallbackUrl = (string) env(
            'LAUNCHER_DOWNLOAD_URL',
            "https://github.com/itzcarlosandres/pelismaratonlauncher/releases/latest/download/PelisMaraton_{$fallbackVersion}_x64-setup.exe"
        );
        $defaultNotes = 'Motor torrent integrado, notificaciones nativas en Windows, bandeja del sistema y buscador rápido Ctrl+K.';

        if (filled(env('LAUNCHER_DOWNLOAD_URL'))) {
            return [
                'version' => $fallbackVersion,
                'download_url' => $fallbackUrl,
                'release_url' => self::RELEASES_PAGE,
                'notes' => $defaultNotes,
            ];
        }

        return Cache::remember(self::CACHE_KEY, 1800, function () use ($fallbackVersion, $fallbackUrl, $defaultNotes): array {
            try {
                $response = Http::withOptions(CertificateAuthority::options())
                    ->timeout(4)
                    ->acceptJson()
                    ->withHeaders(['User-Agent' => 'PelisMaraton-Web'])
                    ->get(self::GITHUB_LATEST_API);

                if ($response->successful()) {
                    $data = $response->json();
                    $tag = trim((string) ($data['tag_name'] ?? ''));
                    $version = ltrim($tag, 'vV') ?: $fallbackVersion;

                    $exeAsset = collect((array) ($data['assets'] ?? []))
                        ->first(fn (array $asset): bool => str_ends_with(strtolower((string) ($asset['name'] ?? '')), '.exe'));

                    $downloadUrl = (string) ($exeAsset['browser_download_url'] ?? "https://github.com/itzcarlosandres/pelismaratonlauncher/releases/latest/download/PelisMaraton_{$version}_x64-setup.exe");
                    $body = trim((string) ($data['body'] ?? ''));

                    return [
                        'version' => $version,
                        'download_url' => $downloadUrl,
                        'release_url' => (string) ($data['html_url'] ?? self::RELEASES_PAGE),
                        'notes' => $body !== '' ? $body : $defaultNotes,
                    ];
                }
            } catch (\Throwable) {
                // Respaldo seguro si GitHub no responde
            }

            return [
                'version' => $fallbackVersion,
                'download_url' => $fallbackUrl,
                'release_url' => self::RELEASES_PAGE,
                'notes' => $defaultNotes,
            ];
        });
    }
}
