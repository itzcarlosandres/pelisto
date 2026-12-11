<?php

namespace App\Http\Controllers;

use App\Services\AdminNotificationService;
use App\Services\MediaCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function store(Request $request, string $type, int $media): RedirectResponse
    {
        $item = MediaCatalog::query($type)->findOrFail($media);
        $data = $request->validate(['body' => ['required', 'string', 'max:2000']], ['body.required' => 'Escribe un comentario.', 'body.max' => 'El comentario no puede superar 2000 caracteres.']);
        $comment = $request->user()->comments()->create(['media_type' => $type, 'media_id' => $media, 'body' => trim($data['body']), 'status' => 'pending']);

        AdminNotificationService::notifyNewComment($comment);

        return redirect(MediaCatalog::url($item).'#comentarios')->with('status', 'Comentario enviado. Se publicará cuando el administrador lo apruebe.');
    }
}
