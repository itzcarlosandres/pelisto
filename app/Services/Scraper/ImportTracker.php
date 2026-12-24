<?php

namespace App\Services\Scraper;

use Illuminate\Support\Facades\Cache;

/**
 * Guarda en caché el estado de una importación lanzada en segundo plano,
 * para que el panel pueda consultarlo sin bloquear la petición.
 */
class ImportTracker
{
    public const STATUS_QUEUED = 'queued';

    public const STATUS_RUNNING = 'running';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_FAILED = 'failed';

    /**
     * Horas que se conserva el estado de una importación.
     */
    protected const TTL_HOURS = 3;

    /**
     * Registra una importación recién encolada.
     *
     * @return array<string, mixed>
     */
    public function queue(string $id, string $type, string $url, ?string $title = null): array
    {
        $recentIds = Cache::get('scraper-import:recent-ids', []);
        $recentIds = is_array($recentIds) ? $recentIds : [];
        array_unshift($recentIds, $id);
        $recentIds = array_values(array_unique(array_slice($recentIds, 0, 40)));
        Cache::put('scraper-import:recent-ids', $recentIds, now()->addHours(self::TTL_HOURS));

        return $this->put($id, [
            'id' => $id,
            'type' => $type,
            'url' => $url,
            'title' => $title,
            'status' => self::STATUS_QUEUED,
            'message' => null,
            'result' => null,
        ]);
    }

    /**
     * Devuelve las importaciones recientes registradas en caché.
     *
     * @return array<int, array<string, mixed>>
     */
    public function recent(): array
    {
        $recentIds = Cache::get('scraper-import:recent-ids', []);
        if (! is_array($recentIds) || $recentIds === []) {
            return [];
        }

        $items = [];
        foreach ($recentIds as $id) {
            if (! is_string($id) || $id === '') {
                continue;
            }
            $status = $this->status($id);
            if ($status !== null) {
                $items[] = $status;
            }
        }

        return $items;
    }

    public function clearCompleted(): void
    {
        $recentIds = Cache::get('scraper-import:recent-ids', []);
        if (! is_array($recentIds) || $recentIds === []) {
            return;
        }

        $activeIds = [];
        foreach ($recentIds as $id) {
            if (! is_string($id) || $id === '') {
                continue;
            }
            $status = $this->status($id);
            if ($status !== null && in_array($status['status'] ?? '', [self::STATUS_QUEUED, self::STATUS_RUNNING], true)) {
                $activeIds[] = $id;
            }
        }

        Cache::put('scraper-import:recent-ids', $activeIds, now()->addHours(self::TTL_HOURS));
    }

    public function running(string $id): void
    {
        $this->update($id, ['status' => self::STATUS_RUNNING]);
    }

    /**
     * @param  array<string, mixed>  $result
     */
    public function completed(string $id, string $message, array $result = []): void
    {
        $this->update($id, [
            'status' => self::STATUS_COMPLETED,
            'message' => $message,
            'result' => $result,
            'title' => $result['title'] ?? null,
        ]);
    }

    public function failed(string $id, string $message): void
    {
        $this->update($id, [
            'status' => self::STATUS_FAILED,
            'message' => $message,
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function status(string $id): ?array
    {
        $status = Cache::get($this->key($id));

        return is_array($status) ? $status : null;
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    protected function update(string $id, array $values): array
    {
        $status = array_merge(
            $this->status($id) ?? ['id' => $id, 'type' => null, 'url' => null, 'title' => null, 'status' => self::STATUS_QUEUED, 'message' => null, 'result' => null],
            $values
        );

        return $this->put($id, $status);
    }

    /**
     * @param  array<string, mixed>  $status
     * @return array<string, mixed>
     */
    protected function put(string $id, array $status): array
    {
        $status['updated_at'] = now()->toIso8601String();

        Cache::put($this->key($id), $status, now()->addHours(self::TTL_HOURS));

        return $status;
    }

    protected function key(string $id): string
    {
        return 'scraper-import:'.$id;
    }
}
