<?php

namespace App\Services;

use App\Models\Movie;
use App\Models\Series;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TelegramPublisherService
{
    public function __construct(
        protected SettingsService $settings,
    ) {}

    public static function defaultTemplate(): string
    {
        return implode("\n", [
            '🎬 <b>¡NUEVO ESTRENO PUBLICADO!</b>',
            '',
            '🎞️ <b>Título:</b> {title}',
            '📂 <b>Tipo:</b> {type}',
            '📅 <b>Año:</b> {year}',
            '✨ <b>Calidad:</b> {quality}',
            '📦 <b>Tamaño:</b> {size}',
            '🎭 <b>Géneros:</b> {genres}',
            '⭐ <b>Valoración:</b> {rating}',
            '',
            '📝 <i>{synopsis}</i>',
            '',
            '🔗 {url}',
        ]);
    }

    public static function defaultButtonText(): string
    {
        return '¿Problemas con la descarga o buscas otro título? Únete a nuestro Telegram';
    }

    /**
     * @return array{ok: bool, message: string, bot_username?: string}
     */
    public function testConnection(?string $token = null, ?string $channelId = null): array
    {
        $token = trim((string) ($token ?? $this->settings->get('telegram_bot_token', '')));
        $channelId = trim((string) ($channelId ?? $this->settings->get('telegram_channel_id', '')));

        if ($token === '') {
            return ['ok' => false, 'message' => 'Ingresa el Token del Bot de Telegram primero.'];
        }

        try {
            $meResponse = Http::timeout(10)->get("https://api.telegram.org/bot{$token}/getMe");
            $meData = $meResponse->json();

            if (! $meResponse->successful() || empty($meData['ok'])) {
                $desc = $meData['description'] ?? 'Token inválido o rechazado por Telegram.';

                return ['ok' => false, 'message' => "Error de bot: {$desc}"];
            }

            $botUsername = $meData['result']['username'] ?? 'Bot';

            if ($channelId !== '') {
                $chatResponse = Http::timeout(10)->get("https://api.telegram.org/bot{$token}/getChat", [
                    'chat_id' => $channelId,
                ]);
                $chatData = $chatResponse->json();

                if (! $chatResponse->successful() || empty($chatData['ok'])) {
                    $desc = $chatData['description'] ?? 'No se encontró el canal o el bot no tiene acceso.';

                    return [
                        'ok' => false,
                        'bot_username' => $botUsername,
                        'message' => "Bot @{$botUsername} conectado, pero falló el canal ({$channelId}): {$desc}",
                    ];
                }

                $chatTitle = $chatData['result']['title'] ?? $channelId;

                return [
                    'ok' => true,
                    'bot_username' => $botUsername,
                    'message' => "Conexión exitosa: @{$botUsername} conectado al canal «{$chatTitle}».",
                ];
            }

            return [
                'ok' => true,
                'bot_username' => $botUsername,
                'message' => "Bot @{$botUsername} verificado correctamente.",
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'No se pudo conectar con Telegram: '.$e->getMessage()];
        }
    }

    /**
     * @return array{sent_today: int, daily_limit: int, pending_count: int, total_sent: int}
     */
    public function stats(): array
    {
        $today = today();

        $sentToday = Movie::published()->whereDate('telegram_sent_at', $today)->count()
            + Series::published()->whereDate('telegram_sent_at', $today)->count();

        $pendingCount = Movie::published()->whereNull('telegram_sent_at')->count()
            + Series::published()->whereNull('telegram_sent_at')->count();

        $totalSent = Movie::published()->whereNotNull('telegram_sent_at')->count()
            + Series::published()->whereNotNull('telegram_sent_at')->count();

        $dailyLimit = max(0, (int) $this->settings->get('telegram_daily_limit', '20'));

        return [
            'sent_today' => $sentToday,
            'daily_limit' => $dailyLimit,
            'pending_count' => $pendingCount,
            'total_sent' => $totalSent,
        ];
    }

    public function isAutopilotEnabled(): bool
    {
        return filter_var($this->settings->get('telegram_autopilot_enabled', '0'), FILTER_VALIDATE_BOOLEAN);
    }

    public function intervalMinutes(): int
    {
        $minutes = (int) $this->settings->get('telegram_interval_minutes', '1');

        return in_array($minutes, [1, 5, 15, 30, 60, 120], true) ? $minutes : 1;
    }

    public function cronExpression(): string
    {
        return match ($this->intervalMinutes()) {
            5 => '*/5 * * * *',
            15 => '*/15 * * * *',
            30 => '*/30 * * * *',
            60 => '0 * * * *',
            120 => '0 */2 * * *',
            default => '* * * * *',
        };
    }

    public function canDispatchNow(): bool
    {
        $interval = $this->intervalMinutes();
        if ($interval <= 1) {
            return true;
        }

        $lastRun = trim((string) $this->settings->get('telegram_last_run_at', ''));
        if ($lastRun === '') {
            return true;
        }

        try {
            $elapsed = Carbon::parse($lastRun)->diffInSeconds(now(), false);
            $tolerance = $interval >= 5 ? 90 : 10;

            return $elapsed >= (($interval * 60) - $tolerance);
        } catch (\Throwable) {
            return true;
        }
    }

    public function canDispatchToday(): bool
    {
        $stats = $this->stats();

        return $stats['daily_limit'] === 0 || $stats['sent_today'] < $stats['daily_limit'];
    }

    public function nextPendingItem(): Movie|Series|null
    {
        $movie = Movie::published()
            ->whereNull('telegram_sent_at')
            ->with(['genres', 'torrents'])
            ->latest('id')
            ->first();

        $series = Series::published()
            ->whereNull('telegram_sent_at')
            ->with(['genres', 'torrents'])
            ->latest('id')
            ->first();

        if (! $movie) {
            return $series;
        }

        if (! $series) {
            return $movie;
        }

        return $movie->created_at >= $series->created_at ? $movie : $series;
    }

    /**
     * @return array{dispatched: bool, message: string, item?: Movie|Series}
     */
    public function dispatchNext(bool $ignoreAutopilot = false, bool $ignoreDailyLimit = false): array
    {
        $token = trim((string) $this->settings->get('telegram_bot_token', ''));
        $channelId = trim((string) $this->settings->get('telegram_channel_id', ''));

        if ($token === '' || $channelId === '') {
            return [
                'dispatched' => false,
                'message' => 'Falta configurar el Token del Bot o el ID del Canal de Telegram.',
            ];
        }

        if (! $ignoreAutopilot && ! $this->isAutopilotEnabled()) {
            return [
                'dispatched' => false,
                'message' => 'El piloto automático de Telegram está desactivado.',
            ];
        }

        if (! $ignoreAutopilot && ! $this->canDispatchNow()) {
            return [
                'dispatched' => false,
                'message' => "Esperando el intervalo configurado ({$this->intervalMinutes()} min) para el próximo envío.",
            ];
        }

        if (! $ignoreDailyLimit && ! $this->canDispatchToday()) {
            return [
                'dispatched' => false,
                'message' => 'Se alcanzó el límite máximo diario de envíos a Telegram.',
            ];
        }

        $lock = Cache::lock('telegram:dispatch-next', 45);
        if (! $lock->get()) {
            return [
                'dispatched' => false,
                'message' => 'Ya hay un envío a Telegram en curso.',
            ];
        }

        try {
            $item = $this->nextPendingItem();

            if (! $item) {
                return [
                    'dispatched' => false,
                    'message' => 'No hay películas o series pendientes por publicar en Telegram.',
                ];
            }

            return $this->sendAndMark($token, $channelId, $item);
        } finally {
            $lock->release();
        }
    }

    /**
     * Publica inmediatamente una película o serie recién publicada si el piloto automático está activo.
     *
     * @return array{dispatched: bool, message: string, retry?: bool, item?: Movie|Series}
     */
    public function dispatchItem(Movie|Series $item): array
    {
        $token = trim((string) $this->settings->get('telegram_bot_token', ''));
        $channelId = trim((string) $this->settings->get('telegram_channel_id', ''));

        if ($token === '' || $channelId === '') {
            return ['dispatched' => false, 'message' => 'Falta configurar el Token del Bot o el ID del Canal de Telegram.'];
        }

        if (! $this->isAutopilotEnabled()) {
            return ['dispatched' => false, 'message' => 'El piloto automático de Telegram está desactivado.'];
        }

        if (! $this->canDispatchToday()) {
            return ['dispatched' => false, 'message' => 'Se alcanzó el límite máximo diario de envíos a Telegram.'];
        }

        $lock = Cache::lock('telegram:dispatch-next', 45);
        if (! $lock->get()) {
            return ['dispatched' => false, 'retry' => true, 'message' => 'Ya hay un envío a Telegram en curso.'];
        }

        try {
            $fresh = $item->fresh(['genres', 'torrents']);
            if (! $fresh || $fresh->status !== 'published' || $fresh->telegram_sent_at !== null) {
                return ['dispatched' => false, 'message' => 'El título ya fue enviado o no está publicado.'];
            }

            return $this->sendAndMark($token, $channelId, $fresh);
        } finally {
            $lock->release();
        }
    }

    /**
     * @return array{dispatched: bool, message: string, item?: Movie|Series}
     */
    protected function sendAndMark(string $token, string $channelId, Movie|Series $item): array
    {
        $sent = $this->sendItem($token, $channelId, $item);

        $this->settings->setMany([
            'telegram_last_run_at' => now()->toDateTimeString(),
            'telegram_last_status' => $sent['ok'] ? 'ok' : 'error',
            'telegram_last_error' => $sent['ok'] ? '' : $sent['message'],
        ]);

        if (! $sent['ok']) {
            return [
                'dispatched' => false,
                'message' => $sent['message'],
            ];
        }

        $item->telegram_sent_at = now();
        $item->saveQuietly();

        return [
            'dispatched' => true,
            'message' => "Publicado en Telegram: {$item->title}",
            'item' => $item,
        ];
    }

    public function renderMessage(Movie|Series $item, ?string $template = null): string
    {
        $template ??= (string) $this->settings->get('telegram_template', self::defaultTemplate());

        if (trim($template) === '') {
            $template = self::defaultTemplate();
        }

        $isSeries = $item instanceof Series;
        $url = route($isSeries ? 'series.show' : 'movie.show', $item->slug);
        $year = $isSeries ? ($item->first_air_year ?: 'N/D') : ($item->release_year ?: 'N/D');
        $rating = $item->imdb_rating ?: ($item->rating_tmdb ?: 'N/D');

        $torrents = $item->relationLoaded('torrents') ? $item->torrents : $item->torrents()->get();
        $qualities = $torrents->pluck('quality')->filter()->unique()->values()->implode(', ');
        $firstSize = $torrents->pluck('file_size')->filter()->first();

        $genres = $item->relationLoaded('genres') ? $item->genres : $item->genres()->get();
        $genresText = $genres->pluck('name')->take(4)->implode(', ');

        $synopsis = trim(strip_tags((string) $item->synopsis));
        $synopsis = $synopsis !== '' ? Str::limit($synopsis, 220) : 'Sin sinopsis disponible.';

        $replacements = [
            '{title}' => e($item->title),
            '{type}' => $isSeries ? 'Serie' : 'Película',
            '{year}' => e((string) $year),
            '{quality}' => e($qualities !== '' ? $qualities : 'HD'),
            '{size}' => e($firstSize ?: 'Varios'),
            '{genres}' => e($genresText !== '' ? $genresText : 'General'),
            '{rating}' => e((string) $rating),
            '{synopsis}' => e($synopsis),
            '{url}' => e($url),
        ];

        return strtr($template, $replacements);
    }

    /**
     * @return array{ok: bool, message: string}
     */
    protected function sendItem(string $token, string $channelId, Movie|Series $item): array
    {
        $isSeries = $item instanceof Series;
        $url = route($isSeries ? 'series.show' : 'movie.show', $item->slug);
        $message = $this->renderMessage($item);

        $isPublicHttpsUrl = str_starts_with($url, 'https://') || (str_starts_with($url, 'http://') && ! str_contains($url, 'localhost') && ! str_contains($url, '127.0.0.1'));

        $replyMarkup = $isPublicHttpsUrl ? json_encode([
            'inline_keyboard' => [
                [
                    [
                        'text' => $isSeries ? '📺 Ver Serie y Descargar' : '🎬 Ver Película y Descargar',
                        'url' => $url,
                    ],
                ],
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;

        try {
            $posterDisk = Storage::disk('public');
            $hasLocalPoster = ! empty($item->poster_path) && $posterDisk->exists($item->poster_path);
            $response = null;

            if ($hasLocalPoster) {
                $caption = mb_strlen($message) > 1000
                    ? Str::limit(strip_tags($message), 980)."\n\n🔗 ".e($url)
                    : $message;

                $payload = [
                    'chat_id' => $channelId,
                    'caption' => $caption,
                    'parse_mode' => 'HTML',
                ];
                if ($replyMarkup !== null) {
                    $payload['reply_markup'] = $replyMarkup;
                }

                $response = Http::timeout(20)
                    ->attach('photo', $posterDisk->get($item->poster_path), basename($item->poster_path))
                    ->post("https://api.telegram.org/bot{$token}/sendPhoto", $payload);

                // Si Telegram rechaza la foto (ej. formato webp o tamaño), reintentar como mensaje de texto
                $photoData = $response->json();
                if (! $response->successful() || empty($photoData['ok'])) {
                    Log::warning("TelegramPublisherService: sendPhoto falló para {$item->title}, reintentando con sendMessage: ".($photoData['description'] ?? ('HTTP '.$response->status())));
                    $response = null;
                }
            }

            if ($response === null) {
                $text = mb_strlen($message) > 4000
                    ? Str::limit(strip_tags($message), 3950)
                    : $message;

                $payload = [
                    'chat_id' => $channelId,
                    'text' => $text,
                    'parse_mode' => 'HTML',
                    'disable_web_page_preview' => false,
                ];
                if ($replyMarkup !== null) {
                    $payload['reply_markup'] = $replyMarkup;
                }

                $response = Http::timeout(15)->post("https://api.telegram.org/bot{$token}/sendMessage", $payload);
            }

            $data = $response->json();

            if (! $response->successful() || empty($data['ok'])) {
                $desc = $data['description'] ?? ('HTTP '.$response->status());
                Log::warning("TelegramPublisherService: Fallo enviando {$item->title} a {$channelId}: {$desc}");

                return ['ok' => false, 'message' => "Telegram rechazó el envío: {$desc}"];
            }

            return ['ok' => true, 'message' => 'Enviado correctamente.'];
        } catch (\Throwable $e) {
            Log::error("TelegramPublisherService: Excepción enviando {$item->title}: {$e->getMessage()}");

            return ['ok' => false, 'message' => 'Error de conexión con Telegram: '.$e->getMessage()];
        }
    }
}
