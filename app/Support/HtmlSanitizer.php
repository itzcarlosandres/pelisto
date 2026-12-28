<?php

namespace App\Support;

class HtmlSanitizer
{
    private const ALLOWED_TAGS = '<p><br><strong><b><em><i><u><ul><ol><li><h2><h3><h4><h5><blockquote>';

    /**
     * Limpia HTML editorial para prevenir XSS conservando formato básico seguro.
     */
    public static function cleanEditorial(?string $html): string
    {
        if (! is_string($html) || trim($html) === '') {
            return '';
        }

        // Eliminar bloques peligrosos completos (<script>, <style>, <iframe>, <object>, <embed>, <svg>)
        $cleaned = preg_replace('/<(script|style|iframe|object|embed|svg)\b[^>]*>.*?<\/\1>/is', '', $html) ?? $html;
        $cleaned = strip_tags($cleaned, self::ALLOWED_TAGS);

        // Quitar atributos de cualquier etiqueta permitida (evita onclick, onerror, style, etc.)
        return preg_replace('/<([a-z0-9]+)\s+[^>]*>/i', '<$1>', $cleaned) ?? $cleaned;
    }
}
