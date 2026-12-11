<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Installation\EnvWriter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstallationTest extends TestCase
{
    use RefreshDatabase;

    private string $envPath;

    private string $lockPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->envPath = (string) tempnam(sys_get_temp_dir(), 'install-env');
        $this->lockPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'install-lock-'.uniqid();
        file_put_contents($this->envPath, "APP_NAME=Laravel\nAPP_KEY=\n");

        config([
            'installation.env_path' => $this->envPath,
            'installation.lock_path' => $this->lockPath,
            'installation.create_storage_link' => false,
            'session.driver' => 'array',
        ]);
    }

    protected function tearDown(): void
    {
        @unlink($this->envPath);
        @unlink($this->lockPath);

        parent::tearDown();
    }

    public function test_the_installer_is_hidden_when_the_project_is_installed(): void
    {
        User::factory()->create();

        $this->get('/instalar')->assertNotFound();
    }

    public function test_the_installer_form_is_shown_when_there_are_no_users(): void
    {
        $this->get('/instalar')
            ->assertOk()
            ->assertSee('Pon en marcha tu catálogo')
            ->assertSee('Requisitos del servidor');
    }

    public function test_the_form_validates_required_data(): void
    {
        $this->post('/instalar', [])
            ->assertSessionHasErrors(['app_name', 'app_url', 'admin_name', 'admin_email', 'admin_password']);
    }

    public function test_it_installs_the_project_and_locks_the_installer(): void
    {
        $response = $this->post('/instalar', [
            'app_name' => 'Mi Catálogo',
            'app_url' => 'http://127.0.0.1:8050',
            'environment' => 'local',
            'db_connection' => 'sqlite',
            'db_database' => ':memory:',
            'admin_name' => 'Carlos',
            'admin_email' => 'Carlos@Example.com',
            'admin_password' => 'ClaveSegura123',
            'admin_password_confirmation' => 'ClaveSegura123',
        ]);

        $response->assertOk()->assertSee('Instalación completada');

        $this->assertDatabaseHas('users', ['email' => 'carlos@example.com', 'is_admin' => true]);
        $this->assertFileExists($this->lockPath);
        $this->assertStringContainsString('APP_NAME="Mi Catálogo"', (string) file_get_contents($this->envPath));

        // El instalador queda bloqueado tras la instalación.
        $this->get('/instalar')->assertNotFound();
    }

    public function test_env_writer_preserves_dollar_backreferences_in_values(): void
    {
        $writer = app(EnvWriter::class);
        $writer->write($this->envPath, [
            'APP_NAME' => 'Cine $100% Real \1',
        ]);

        $this->assertStringContainsString('APP_NAME="Cine $100% Real \\\\1"', (string) file_get_contents($this->envPath));
    }
}
