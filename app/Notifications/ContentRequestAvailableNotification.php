<?php

namespace App\Notifications;

use App\Models\ContentRequest;
use App\Models\Movie;
use App\Models\Series;
use App\Services\MediaCatalog;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ContentRequestAvailableNotification extends Notification
{
    use Queueable;

    public function __construct(
        public ContentRequest $contentRequest,
        public Movie|Series $media,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'request_id' => $this->contentRequest->id,
            'media_type' => $this->media instanceof Series ? 'series' : 'movie',
            'media_id' => $this->media->id,
            'title' => $this->media->title,
            'url' => MediaCatalog::url($this->media),
            'message' => "¡Tu pedido \"{$this->media->title}\" ya está disponible!",
        ];
    }
}
