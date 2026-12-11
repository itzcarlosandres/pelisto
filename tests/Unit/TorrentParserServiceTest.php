<?php

namespace Tests\Unit;

use App\Services\TorrentParserService;
use PHPUnit\Framework\TestCase;

class TorrentParserServiceTest extends TestCase
{
    protected TorrentParserService $parser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->parser = new TorrentParserService;
    }

    public function test_it_decodes_a_single_file_torrent(): void
    {
        $info = [
            'name' => 'Pelicula 1080p',
            'length' => 1073741824,
            'piece length' => 262144,
            'pieces' => str_repeat("\x00", 20),
        ];

        $path = $this->writeTempTorrent($this->buildTorrent($info));

        $result = $this->parser->parse($path);

        $this->assertSame(sha1($this->parser->encode($info)), $result['info_hash']);
        $this->assertSame('1 GB', $result['file_size']);
        $this->assertSame(1073741824, $result['file_size_bytes']);
        $this->assertStringStartsWith('magnet:?xt=urn:btih:'.$result['info_hash'], $result['magnet_link']);
        $this->assertStringContainsString('tr=', $result['magnet_link']);
    }

    public function test_it_sums_the_size_of_multi_file_torrents(): void
    {
        $info = [
            'name' => 'Serie',
            'piece length' => 262144,
            'pieces' => str_repeat("\x00", 20),
            'files' => [
                ['length' => 536870912, 'path' => ['ep1.mkv']],
                ['length' => 536870912, 'path' => ['ep2.mkv']],
            ],
        ];

        $path = $this->writeTempTorrent($this->buildTorrent($info));

        $result = $this->parser->parse($path);

        $this->assertSame('1 GB', $result['file_size']);
        $this->assertSame(1073741824, $result['file_size_bytes']);
    }

    public function test_it_uses_the_announce_tracker_in_the_magnet_link(): void
    {
        $info = [
            'name' => 'Pelicula',
            'length' => 1024,
            'piece length' => 262144,
            'pieces' => str_repeat("\x00", 20),
        ];

        $announce = 'http://tracker.test/announce';
        $torrent = 'd8:announce'.strlen($announce).':'.$announce.'4:info'.$this->parser->encode($info).'e';
        $path = $this->writeTempTorrent($torrent);

        $result = $this->parser->parse($path);

        $this->assertStringContainsString(rawurlencode($announce), $result['magnet_link']);
    }

    public function test_it_rejects_invalid_torrents(): void
    {
        $path = $this->writeTempTorrent('esto no es bencode');

        $this->expectException(\RuntimeException::class);

        $this->parser->parse($path);
    }

    protected function buildTorrent(array $info): string
    {
        return 'd4:info'.$this->parser->encode($info).'e';
    }

    protected function writeTempTorrent(string $content): string
    {
        $path = tempnam(sys_get_temp_dir(), 'torrent').'.torrent';

        file_put_contents($path, $content);

        return $path;
    }
}
