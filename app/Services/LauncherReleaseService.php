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

    /** @return array{version: string, download_url: string, macos_url: ?string, linux_url: ?string, linux_deb_url: ?string, release_url: string, notes: string} */
    public function latest(): array
    {
        $fallbackVersion = ltrim((string) env('LAUNCHER_LATEST_VERSION', '0.1.0'), 'vV');
        $fallbackUrl = (string) env(
            'LAUNCHER_DOWNLOAD_URL',
            "https://github.com/itzcarlosandres/pelismaratonlauncher/releases/latest/download/PelisMaraton_{$fallbackVersion}_x64-setup.exe"
        );
        $defaultNotes = 'Motor torrent integrado, notificaciones nativas, bandeja del sistema y buscador rápido Ctrl+K.';

        if (filled(env('LAUNCHER_DOWNLOAD_URL'))) {
            return [
                'version' => $fallbackVersion,
                'download_url' => $fallbackUrl,
                'macos_url' => null,
                'linux_url' => null,
                'linux_deb_url' => null,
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
                    $assets = collect((array) ($data['assets'] ?? []));

                    $exeAsset = $assets->first(fn (array $asset): bool => str_ends_with(strtolower((string) ($asset['name'] ?? '')), '.exe'));
                    $macAsset = $assets->first(fn (array $asset): bool => str_ends_with(strtolower((string) ($asset['name'] ?? '')), '.dmg'));
                    $linuxAppImageAsset = $assets->first(fn (array $asset): bool => str_ends_with(strtolower((string) ($asset['name'] ?? '')), '.appimage'));
                    $linuxDebAsset = $assets->first(fn (array $asset): bool => str_ends_with(strtolower((string) ($asset['name'] ?? '')), '.deb'));

                    $downloadUrl = (string) ($exeAsset['browser_download_url'] ?? "https://github.com/itzcarlosandres/pelismaratonlauncher/releases/latest/download/PelisMaraton_{$version}_x64-setup.exe");
                    $body = trim((string) ($data['body'] ?? ''));

                    return [
                        'version' => $version,
                        'download_url' => $downloadUrl,
                        'macos_url' => isset($macAsset['browser_download_url']) ? (string) $macAsset['browser_download_url'] : null,
                        'linux_url' => isset($linuxAppImageAsset['browser_download_url']) ? (string) $linuxAppImageAsset['browser_download_url'] : (isset($linuxDebAsset['browser_download_url']) ? (string) $linuxDebAsset['browser_download_url'] : null),
                        'linux_deb_url' => isset($linuxDebAsset['browser_download_url']) ? (string) $linuxDebAsset['browser_download_url'] : null,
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
                'macos_url' => null,
                'linux_url' => null,
                'linux_deb_url' => null,
                'release_url' => self::RELEASES_PAGE,
                'notes' => $defaultNotes,
            ];
        });
    }
}
