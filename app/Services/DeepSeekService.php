<?php

namespace App\Services;

use App\Models\Movie;
use App\Models\Series;
use DOMDocument;
use DOMElement;
use DOMNode;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Cliente para la API de DeepSeek encargado de generar sinopsis originales,
 * contenido editorial enriquecido con enlaces internos y metadatos SEO.
 */
class DeepSeekService
{
    private const ALLOWED_TAGS = ['h3', 'h4', 'p', 'ul', 'ol', 'li', 'strong', 'em', 'a'];

    public function __construct(
        protected SettingsService $settings,
    ) {}

    public function apiKey(): string
    {
        return trim((string) ($this->settings->get('deepseek_api_key', '') ?? ''));
    }

    public function isConfigured(): bool
    {
        return $this->apiKey() !== '';
    }

    public function shouldAutoEnrich(): bool
    {
        $site = $this->settings->site();

        return ! empty($site['deepseek_enabled']) && $this->isConfigured();
    }

    public function baseUrl(): string
    {
        return rtrim((string) config('services.deepseek.base_url', 'https://api.deepseek.com'), '/');
    }

    public function model(): string
    {
        $configured = trim((string) ($this->settings->site()['deepseek_model'] ?? config('services.deepseek.model', 'deepseek-flash')));

        return match ($configured) {
            '', 'deepseek-chat', 'DeepSeek-V4.1-Flash-1017' => 'deepseek-flash',
            'deepseek-reasoner' => 'deepseek-v4-pro',
            default => $configured,
        };
    }

    /**
     * Valida una API key consultando el listado de modelos en DeepSeek.
     *
     * @return array{valid: bool, message: string}
     */
    public function validateApiKey(string $apiKey): array
    {
        try {
            $response = Http::timeout(12)
                ->acceptJson()
                ->withToken($apiKey)
                ->get($this->baseUrl().'/models');

            if ($response->successful()) {
                return ['valid' => true, 'message' => 'Conexión correcta con DeepSeek.'];
            }

            $message = $response->json('error.message') ?: $response->json('message') ?: 'HTTP '.$response->status();

            return ['valid' => false, 'message' => (string) $message];
        } catch (\Throwable $exception) {
            return ['valid' => false, 'message' => $exception->getMessage()];
        }
    }

    /**
     * Genera y guarda contenido SEO + editorial enriquecido para una película o serie.
     */
    public function enrich(Movie|Series $media, bool $force = false): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        if (! $force && $media->ai_enriched_at !== null) {
            return false;
        }

        $payload = $this->generateFor($media);
        $site = $this->settings->site();
        $autoSeo = (bool) ($site['deepseek_auto_seo'] ?? true);

        $synopsis = trim((string) ($payload['synopsis'] ?? ''));
        $editorialHtml = $this->sanitizeEditorialHtml((string) ($payload['editorial_html'] ?? ''));
        $seoTitle = Str::limit(trim((string) ($payload['seo_title'] ?? '')), 160, '');
        $seoDescription = Str::limit(trim((string) ($payload['seo_description'] ?? '')), 320, '');

        if ($synopsis !== '') {
            $media->synopsis = $synopsis;
        }

        if ($editorialHtml !== '') {
            $media->editorial_content = $editorialHtml;
        }

        if ($autoSeo || blank($media->seo_title)) {
            if ($seoTitle !== '') {
                $media->seo_title = $seoTitle;
            }
        }

        if ($autoSeo || blank($media->seo_description)) {
            if ($seoDescription !== '') {
                $media->seo_description = $seoDescription;
            }
        }

        $media->ai_enriched_at = now();
        $media->save();

        return true;
    }

    /**
     * Solicita a DeepSeek un JSON estructurado con sinopsis, HTML enriquecido y metadatos SEO.
     *
     * @return array{synopsis: string, editorial_html: string, seo_title: string, seo_description: string}
     */
    public function generateFor(Movie|Series $media): array
    {
        $apiKey = $this->apiKey();
        if ($apiKey === '') {
            throw new RuntimeException('No hay ninguna API key de DeepSeek configurada.');
        }

        $isMovie = $media instanceof Movie;
        $media->loadMissing($isMovie ? ['genres', 'actors', 'directors', 'franchise'] : ['genres', 'actors']);

        $catalogRoute = $isMovie ? 'movies.index' : 'series.index';
        $catalogUrl = route($catalogRoute, [], false);
        $genreLinks = $media->genres->map(fn ($genre): array => [
            'name' => $genre->name,
            'url' => route($catalogRoute, ['genre' => $genre->slug], false),
        ])->values()->all();

        $castNames = $media->actors->take(6)->pluck('name')->all();
        $year = $isMovie ? $media->release_year : $media->first_air_year;

        $facts = [
            'tipo' => $isMovie ? 'Película' : 'Serie',
            'titulo' => $media->title,
            'titulo_original' => $media->original_title,
            'anio' => $year,
            'duracion_o_temporadas' => $isMovie
                ? ($media->duration_minutes ? $media->duration_minutes.' minutos' : null)
                : ($media->number_of_seasons ? $media->number_of_seasons.' temporadas' : null),
            'generos' => $genreLinks,
            'reparto_principal' => $castNames,
            'sinopsis_base' => $media->synopsis,
            'catalogo_url' => $catalogUrl,
        ];

        if ($isMovie && $media->directors->isNotEmpty()) {
            $facts['direccion'] = $media->directors->pluck('name')->all();
        }

        $systemPrompt = implode("\n", [
            'Eres un editor cinematográfico experto en SEO en español.',
            'Tu tarea es redactar contenido 100% original, natural y atractivo para fichas de cine y series, evitando copiar texto literal de TMDb o Wikipedia.',
            'REGLAS ESTRICTAS:',
            '1. Usa SOLO los datos reales proporcionados en el JSON de entrada. No inventes actores, directores, años ni premios.',
            '2. Devuelve ÚNICAMENTE un objeto JSON válido con estas 4 claves: "synopsis", "editorial_html", "seo_title", "seo_description".',
            '3. "synopsis": 1 solo párrafo corto y directo (50-80 palabras, máximo 3 líneas), en texto plano, sin spoilers ni HTML.',
            '4. "editorial_html": texto breve y concreto (100-140 palabras máximo) usando SOLO <h3>, <p>, <ul>, <li>, <strong>, <em> y <a href="...">. Incluye un <h3> corto ("¿Por qué verla?"), 1 párrafo breve y 3 viñetas cortas con 1-2 enlaces internos naturales a las URLs de "generos" o "catalogo_url" (nunca enlaces externos).',
            '5. "seo_title": máximo 60 caracteres, claro y atractivo para Google.',
            '6. "seo_description": máximo 155 caracteres, invita al clic sin relleno artificial.',
        ]);

        $response = Http::timeout(45)
            ->acceptJson()
            ->withToken($apiKey)
            ->post($this->baseUrl().'/chat/completions', [
                'model' => $this->model(),
                'temperature' => 0.65,
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => json_encode($facts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)],
                ],
            ]);

        if (! $response->successful()) {
            $error = $response->json('error.message') ?: $response->json('message') ?: 'HTTP '.$response->status();

            throw new RuntimeException('Error en DeepSeek: '.$error);
        }

        $content = (string) ($response->json('choices.0.message.content') ?? '');
        $decoded = json_decode($content, true);

        if (! is_array($decoded)) {
            throw new RuntimeException('DeepSeek devolvió una respuesta JSON inválida.');
        }

        return [
            'synopsis' => (string) ($decoded['synopsis'] ?? ''),
            'editorial_html' => (string) ($decoded['editorial_html'] ?? ''),
            'seo_title' => (string) ($decoded['seo_title'] ?? ''),
            'seo_description' => (string) ($decoded['seo_description'] ?? ''),
        ];
    }

    /**
     * Limpia el HTML generado permitiendo únicamente etiquetas editoriales seguras y enlaces internos.
     */
    public function sanitizeEditorialHtml(string $html): string
    {
        $html = trim($html);
        if ($html === '') {
            return '';
        }

        $previousUseErrors = libxml_use_internal_errors(true);
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->loadHTML('<?xml encoding="utf-8" ?><div id="ai-root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previousUseErrors);

        $root = $dom->getElementById('ai-root');
        if (! $root) {
            return '';
        }

        $this->sanitizeNode($root, $dom);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        return trim($output);
    }

    private function sanitizeNode(DOMNode $node, DOMDocument $dom): void
    {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed'], true)) {
                $node->removeChild($child);

                continue;
            }

            $this->sanitizeNode($child, $dom);

            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                $this->unwrapElement($child, $node);

                continue;
            }

            $href = null;
            if ($tag === 'a') {
                $href = $this->sanitizeInternalHref($child->getAttribute('href'));
                if ($href === null) {
                    $this->unwrapElement($child, $node);

                    continue;
                }
            }

            while ($child->attributes->length > 0) {
                $attr = $child->attributes->item(0);
                if ($attr !== null) {
                    $child->removeAttribute($attr->nodeName);
                }
            }

            if ($tag === 'a' && $href !== null) {
                $child->setAttribute('href', $href);
            }
        }
    }

    private function unwrapElement(DOMElement $element, DOMNode $parent): void
    {
        while ($element->firstChild !== null) {
            $parent->insertBefore($element->firstChild, $element);
        }
        $parent->removeChild($element);
    }

    private function sanitizeInternalHref(string $href): ?string
    {
        $href = trim($href);
        if ($href === '' || str_starts_with(strtolower($href), 'javascript:') || str_starts_with(strtolower($href), 'data:')) {
            return null;
        }

        if (str_starts_with($href, '/') && ! str_starts_with($href, '//')) {
            return $href;
        }

        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        $parsed = parse_url($href);
        if (! is_array($parsed) || empty($parsed['host']) || ! $appHost) {
            return null;
        }

        if (strcasecmp($parsed['host'], $appHost) !== 0) {
            return null;
        }

        $path = $parsed['path'] ?? '/';
        $query = isset($parsed['query']) ? '?'.$parsed['query'] : '';

        return $path.$query;
    }
}
