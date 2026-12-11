<?php

namespace Tests\Unit;

use App\Services\Installation\EnvWriter;
use Tests\TestCase;

class EnvWriterTest extends TestCase
{
    private string $path;

    protected function setUp(): void
    {
        parent::setUp();
        $this->path = (string) tempnam(sys_get_temp_dir(), 'env-writer');
        file_put_contents($this->path, "APP_NAME=Laravel\nAPP_KEY=\n# comentario\nDB_HOST=127.0.0.1\n");
    }

    protected function tearDown(): void
    {
        @unlink($this->path);
        parent::tearDown();
    }

    public function test_it_replaces_existing_values_and_appends_new_ones(): void
    {
        (new EnvWriter)->write($this->path, [
            'APP_NAME' => 'PelículasTorrent',
            'APP_KEY' => 'base64:abc',
            'DB_PASSWORD' => 'secreto con espacios',
        ]);

        $contents = (string) file_get_contents($this->path);

        $this->assertStringContainsString('APP_NAME="PelículasTorrent"', $contents);
        $this->assertStringContainsString('APP_KEY=base64:abc', $contents);
        $this->assertStringContainsString('# comentario', $contents);
        $this->assertStringContainsString('DB_HOST=127.0.0.1', $contents);
        $this->assertStringContainsString('DB_PASSWORD="secreto con espacios"', $contents);
    }

    public function test_it_reads_values(): void
    {
        $writer = new EnvWriter;

        $this->assertSame('Laravel', $writer->get($this->path, 'APP_NAME'));
        $this->assertNull($writer->get($this->path, 'NO_EXISTE'));
    }
}
