<?php

namespace App\Services;

use App\Models\Comment;
use App\Models\ContentRequest;
use App\Models\Report;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Str;

class AdminNotificationService
{
    /**
     * Send a notification synchronously to all administrators so it appears immediately in the database.
     */
    public static function sendToAdmins(Notification $notification): void
    {
        try {
            $admins = User::where('is_admin', true)->get();

            if ($admins->isEmpty()) {
                return;
            }

            $dbNotification = $notification->toDatabase();

            foreach ($admins as $admin) {
                $admin->notifyNow($dbNotification);
            }
        } catch (\Throwable) {
        }
    }

    /**
     * Notify administrators when a new comment is posted.
     */
    public static function notifyNewComment(Comment $comment): void
    {
        $authorName = $comment->user?->name ?? 'Usuario';
        $mediaTitle = $comment->media?->title ?? 'Contenido';
        $bodyPreview = Str::limit(trim($comment->body), 90);

        $notification = Notification::make()
            ->title('Nuevo comentario para moderar')
            ->icon('heroicon-o-chat-bubble-left-ellipsis')
            ->warning()
            ->body("{$authorName} en {$mediaTitle}: \"{$bodyPreview}\"")
            ->actions([
                Action::make('view')
                    ->label('Revisar comentarios')
                    ->url(route('filament.admin.resources.comments.index')),
            ]);

        static::sendToAdmins($notification);
    }

    /**
     * Notify administrators when a torrent link is reported.
     */
    public static function notifyNewReport(Report $report): void
    {
        $torrent = $report->torrent;
        $mediaTitle = $torrent?->movie?->title ?? $torrent?->series?->title ?? 'Enlace Torrent';
        $reasonLabels = [
            'dead_link' => 'Enlace caído / no conecta',
            'fake' => 'Contenido falso o incorrecto',
            'bad_audio' => 'Audio desincronizado o mala calidad',
            'wrong_movie' => 'Contenido equivocado',
        ];
        $reasonText = $reasonLabels[$report->reason] ?? $report->reason;

        $notification = Notification::make()
            ->title('Nuevo reporte de enlace')
            ->icon('heroicon-o-exclamation-triangle')
            ->danger()
            ->body("Torrent reportado en {$mediaTitle} ({$reasonText}).")
            ->actions([
                Action::make('view')
                    ->label('Ver reporte')
                    ->url(route('filament.admin.resources.reports.edit', ['record' => $report->id])),
            ]);

        static::sendToAdmins($notification);
    }

    /**
     * Notify administrators when a new content request is submitted.
     */
    public static function notifyNewRequest(ContentRequest $request): void
    {
        $userName = $request->user?->name ?? 'Usuario';
        $typeLabel = $request->type === 'series' ? 'Serie' : 'Película';
        $title = $request->title;

        $notification = Notification::make()
            ->title('Nuevo pedido de contenido')
            ->icon('heroicon-o-inbox-stack')
            ->info()
            ->body("{$userName} ha pedido la {$typeLabel} \"{$title}\".")
            ->actions([
                Action::make('view')
                    ->label('Ver pedidos')
                    ->url(route('filament.admin.resources.content-requests.index')),
            ]);

        static::sendToAdmins($notification);
    }
}
