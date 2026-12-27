<?php

namespace App\Services;

use App\Models\Movie;
use App\Models\Series;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Contabiliza las visitas de un título una sola vez por visitante y ventana de tiempo.
 */
class ViewCounter
{
    /**
     * Horas durante las que una misma visita no vuelve a sumar.
     */
    protected const WINDOW_HOURS = 6;

    public function increment(Model $media): void
    {
        if (Cache::add($this->key($media), true, now()->addHours(self::WINDOW_HOURS))) {
            $media->increment('views_count');
            if ($media instanceof Movie || $media instanceof Series) {
                $media->refresh();
                app(HotTitleService::class)->evaluateMedia($media);
            }
        }
    }

    /**
     * Clave de deduplicación por título y visitante.
     */
    protected function key(Model $media): string
    {
        return 'title-view:'.$media->getMorphClass().':'.$media->getKey().':'.$this->visitor();
    }

    /**
     * Identifica al visitante por cuenta o, si es invitado, por IP y navegador.
     */
    protected function visitor(): string
    {
        $user = auth()->user();

        if ($user !== null) {
            return 'user:'.$user->getAuthIdentifier();
        }

        return 'guest:'.sha1((string) request()->ip().'|'.(string) request()->userAgent());
    }
}
