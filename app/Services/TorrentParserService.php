<?php

namespace App\Services;

class TorrentParserService
{
    /**
     * Analiza un archivo .torrent y extrae su info hash, tamaño y magnet link.
     *
     * @return array{info_hash: string, file_size: string, file_size_bytes: int, magnet_link: string}
     */
    public function parse(string $filePath): array
    {
        $content = file_get_contents($filePath);
        if ($content === false) {
            throw new \RuntimeException('No se pudo leer el archivo torrent.');
        }

        $decoded = $this->decode($content);
        if (! is_array($decoded) || ! isset($decoded['info']) || ! is_array($decoded['info'])) {
            throw new \RuntimeException('Archivo .torrent inválido.');
        }

        $info = $decoded['info'];
        $infoBytes = $decoded['__info_raw'] ?? $this->encode($info);
        $infoHash = sha1($infoBytes);

        $totalSize = $this->calculateSize($info);
        $fileSize = $this->formatBytes($totalSize);

        $magnet = $this->buildMagnet(
            $infoHash,
            $info['name'] ?? 'torrent',
            $decoded['announce'] ?? null,
            $decoded['announce-list'] ?? null
        );

        return [
            'info_hash' => $infoHash,
            'file_size' => $fileSize,
            'file_size_bytes' => $totalSize,
            'magnet_link' => $magnet,
        ];
    }

    private function calculateSize(array $info): int
    {
        if (isset($info['length'])) {
            return (int) $info['length'];
        }

        $total = 0;
        if (isset($info['files']) && is_array($info['files'])) {
            foreach ($info['files'] as $file) {
                $total += (int) ($file['length'] ?? 0);
            }
        }

        return $total;
    }

    private function buildMagnet(string $infoHash, string $name, ?string $announce, $announceList): string
    {
        $trackers = [];

        if (is_string($announce) && $announce !== '') {
            $trackers[] = $announce;
        }

        if (is_array($announceList)) {
            foreach ($announceList as $tier) {
                if (is_array($tier)) {
                    foreach ($tier as $tracker) {
                        if (is_string($tracker) && $tracker !== '') {
                            $trackers[] = $tracker;
                        }
                    }
                } elseif (is_string($tier) && $tier !== '') {
                    $trackers[] = $tier;
                }
            }
        }

        $publicTrackers = [
            'udp://tracker.openbittorrent.com:6969/announce',
            'udp://tracker.opentrackr.org:1337/announce',
            'udp://open.stealth.si:80/announce',
            'udp://tracker.torrent.eu.org:451/announce',
        ];

        foreach ($publicTrackers as $tracker) {
            if (! in_array($tracker, $trackers, true)) {
                $trackers[] = $tracker;
            }
        }

        $params = ['xt=urn:btih:'.$infoHash, 'dn='.rawurlencode($name)];
        foreach ($trackers as $tracker) {
            $params[] = 'tr='.rawurlencode($tracker);
        }

        return 'magnet:?'.implode('&', $params);
    }

    /**
     * Decodifica contenido bencode conservando los bytes originales del diccionario "info",
     * que son los que se hashean para obtener el info hash.
     */
    public function decode(string $data): mixed
    {
        $pos = 0;

        return $this->decodeValue($data, $pos);
    }

    private function decodeValue(string $data, int &$pos): mixed
    {
        if ($pos >= strlen($data)) {
            throw new \RuntimeException('Bencode: unexpected end of data.');
        }

        $char = $data[$pos];

        return match ($char) {
            'i' => $this->decodeInteger($data, $pos),
            'l' => $this->decodeList($data, $pos),
            'd' => $this->decodeDict($data, $pos),
            default => $this->decodeString($data, $pos),
        };
    }

    private function decodeInteger(string $data, int &$pos): int
    {
        $pos++;
        $end = strpos($data, 'e', $pos);
        if ($end === false) {
            throw new \RuntimeException('Bencode: unterminated integer.');
        }
        $int = (int) substr($data, $pos, $end - $pos);
        $pos = $end + 1;

        return $int;
    }

    private function decodeString(string $data, int &$pos): string
    {
        $colon = strpos($data, ':', $pos);
        if ($colon === false) {
            throw new \RuntimeException('Bencode: missing colon in string.');
        }
        $length = (int) substr($data, $pos, $colon - $pos);
        $pos = $colon + 1;
        $string = substr($data, $pos, $length);
        $pos += $length;

        return $string;
    }

    private function decodeList(string $data, int &$pos): array
    {
        $pos++;
        $list = [];
        while ($pos < strlen($data) && $data[$pos] !== 'e') {
            $list[] = $this->decodeValue($data, $pos);
        }
        $pos++;

        return $list;
    }

    private function decodeDict(string $data, int &$pos): array
    {
        $pos++;
        $dict = [];

        while ($pos < strlen($data) && $data[$pos] !== 'e') {
            $key = $this->decodeValue($data, $pos);
            if (! is_string($key)) {
                throw new \RuntimeException('Bencode: dict key must be string.');
            }

            $valueStart = $pos;
            $value = $this->decodeValue($data, $pos);

            if ($key === 'info') {
                $dict['__info_raw'] = substr($data, $valueStart, $pos - $valueStart);
            }

            $dict[$key] = $value;
        }
        $pos++;

        return $dict;
    }

    /**
     * Codifica un valor a bencode canónico (claves ordenadas).
     */
    public function encode(mixed $value): string
    {
        if (is_int($value) || is_bool($value)) {
            return 'i'.(int) $value.'e';
        }

        if (is_string($value)) {
            return strlen($value).':'.$value;
        }

        if (is_array($value)) {
            if (array_is_list($value)) {
                $out = 'l';
                foreach ($value as $item) {
                    $out .= $this->encode($item);
                }

                return $out.'e';
            }

            ksort($value);
            $out = 'd';
            foreach ($value as $key => $item) {
                $out .= $this->encode((string) $key).$this->encode($item);
            }

            return $out.'e';
        }

        throw new \RuntimeException('Bencode: unsupported type.');
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $index = (int) floor(log($bytes, 1024));
        $index = min($index, count($units) - 1);
        $value = $bytes / (1024 ** $index);

        return round($value, 2).' '.$units[$index];
    }
}
