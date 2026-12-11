<?php

namespace App\Services\Installation;

/**
 * Lee y escribe pares clave=valor en un archivo .env conservando el resto.
 */
class EnvWriter
{
    /**
     * @param  array<string, string|null>  $values
     */
    public function write(string $path, array $values): void
    {
        $contents = is_file($path) ? (string) file_get_contents($path) : '';

        foreach ($values as $key => $value) {
            $line = $key.'='.$this->format((string) $value);
            $pattern = '/^'.preg_quote($key, '/').'=.*$/m';

            if (preg_match($pattern, $contents)) {
                $contents = (string) preg_replace_callback($pattern, fn (): string => $line, $contents, 1);
            } else {
                $contents = rtrim($contents, "\r\n").PHP_EOL.$line.PHP_EOL;
            }
        }

        file_put_contents($path, $contents);
    }

    public function get(string $path, string $key, ?string $default = null): ?string
    {
        if (! is_file($path)) {
            return $default;
        }

        $contents = (string) file_get_contents($path);

        if (preg_match('/^'.preg_quote($key, '/').'=(.*)$/m', $contents, $match)) {
            return trim($match[1], " \t\"'");
        }

        return $default;
    }

    /**
     * Valores simples se escriben tal cual; el resto entre comillas dobles.
     */
    protected function format(string $value): string
    {
        if ($value === '' || preg_match('/^[A-Za-z0-9_\.\-\/:@+]+$/', $value)) {
            return $value;
        }

        return '"'.str_replace(['\\', '"', "\n"], ['\\\\', '\\"', '\\n'], $value).'"';
    }
}
