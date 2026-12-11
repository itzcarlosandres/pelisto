<?php

namespace App\Services\Installation;

use App\Models\User;
use Database\Seeders\QualitySeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use PDO;
use Throwable;

/**
 * Comprueba requisitos y ejecuta la instalación completa del proyecto.
 */
class InstallerService
{
    public function __construct(
        protected EnvWriter $env,
    ) {}

    public function envPath(): string
    {
        return (string) config('installation.env_path', base_path('.env'));
    }

    public function lockPath(): string
    {
        return (string) config('installation.lock_path', storage_path('app/installed.lock'));
    }

    /**
     * Considera instalado el proyecto si existe el bloqueo o hay usuarios.
     */
    public function isInstalled(): bool
    {
        if (is_file($this->lockPath())) {
            return true;
        }

        try {
            return User::query()->exists();
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Requisitos del servidor con su estado.
     *
     * @return array<int, array{label: string, ok: bool, blocking: bool, hint: ?string}>
     */
    public function requirements(): array
    {
        $requirements = [
            ['label' => 'PHP 8.3 o superior', 'ok' => version_compare(PHP_VERSION, '8.3.0', '>='), 'blocking' => true, 'hint' => 'Versión actual: '.PHP_VERSION],
        ];

        foreach (['pdo', 'mbstring', 'openssl', 'tokenizer', 'xml', 'ctype', 'json', 'curl', 'fileinfo', 'dom'] as $extension) {
            $requirements[] = [
                'label' => 'Extensión PHP: '.$extension,
                'ok' => extension_loaded($extension),
                'blocking' => true,
                'hint' => extension_loaded($extension) ? null : 'Actívala en php.ini.',
            ];
        }

        $requirements[] = [
            'label' => 'Conversión de imágenes a WebP (GD)',
            'ok' => extension_loaded('gd') && function_exists('imagewebp'),
            'blocking' => false,
            'hint' => 'Sin ella no se podrán descargar carátulas de películas.',
        ];

        $writable = [
            'storage/' => storage_path(),
            'storage/framework/' => storage_path('framework'),
            'storage/framework/sessions/' => storage_path('framework/sessions'),
            'storage/framework/views/' => storage_path('framework/views'),
            'storage/framework/cache/' => storage_path('framework/cache'),
            'bootstrap/cache/' => base_path('bootstrap/cache'),
            '.env' => is_file($this->envPath()) ? $this->envPath() : dirname($this->envPath()),
        ];

        foreach ($writable as $label => $path) {
            $requirements[] = [
                'label' => 'Permiso de escritura: '.$label,
                'ok' => is_dir($path) ? is_writable($path) : is_writable(dirname($path)),
                'blocking' => true,
                'hint' => 'Ajusta los permisos del archivo o carpeta.',
            ];
        }

        $requirements[] = [
            'label' => 'Assets compilados (public/build)',
            'ok' => is_file(public_path('build/manifest.json')),
            'blocking' => false,
            'hint' => 'Ejecuta «npm install && npm run build» para que el sitio se vea correctamente.',
        ];

        return $requirements;
    }

    public function hasBlockingRequirements(): bool
    {
        foreach ($this->requirements() as $requirement) {
            if ($requirement['blocking'] && ! $requirement['ok']) {
                return true;
            }
        }

        return false;
    }

    /**
     * Ejecuta la instalación y devuelve el administrador creado.
     *
     * @param  array<string, mixed>  $data
     */
    public function install(array $data): User
    {
        if ($this->hasBlockingRequirements()) {
            throw ValidationException::withMessages(['requirements' => 'El servidor no cumple los requisitos mínimos de la instalación.']);
        }

        $connection = (string) $data['db_connection'];
        $database = $connection === 'sqlite'
            ? $this->prepareSqliteDatabase($data['db_database'] ?? null)
            : (string) $data['db_database'];

        $this->configureDatabase($connection, $database, $data);

        if ($connection === 'mysql') {
            $this->ensureMysqlDatabase($data);
        }

        $this->assertDatabaseConnection($connection);

        $appKey = $this->env->get($this->envPath(), 'APP_KEY') ?: 'base64:'.base64_encode(random_bytes(32));

        $this->writeEnvironment($data, $connection, $database, $appKey);

        config([
            'app.key' => $appKey,
            'app.name' => $data['app_name'],
            'app.url' => $data['app_url'],
        ]);

        Artisan::call('migrate', ['--force' => true]);

        $admin = User::create([
            'name' => $data['admin_name'],
            'email' => mb_strtolower(trim((string) $data['admin_email'])),
            'password' => $data['admin_password'],
            'is_admin' => true,
        ]);

        if (config('installation.seed_qualities', true) && class_exists(QualitySeeder::class)) {
            Artisan::call('db:seed', ['--class' => QualitySeeder::class, '--force' => true]);
        }

        if (config('installation.create_storage_link', true) && ! file_exists(public_path('storage'))) {
            try {
                Artisan::call('storage:link');
            } catch (Throwable) {
                // El enlace se puede crear luego a mano; no bloquea la instalación.
            }
        }

        if (config('installation.publish_filament_assets', true)) {
            try {
                Artisan::call('filament:assets');
            } catch (Throwable) {
                // Se puede ejecutar luego con php artisan filament:assets.
            }
        }

        File::ensureDirectoryExists(dirname($this->lockPath()));
        file_put_contents($this->lockPath(), now()->toIso8601String());

        return $admin;
    }

    /**
     * Crea el archivo SQLite si hace falta y devuelve su ruta.
     */
    protected function prepareSqliteDatabase(?string $path): string
    {
        $path = trim((string) $path);

        if ($path === '' || $path === ':memory:') {
            $path = $path === ':memory:' ? $path : database_path('database.sqlite');
        }

        if ($path !== ':memory:') {
            File::ensureDirectoryExists(dirname($path));
            if (! is_file($path)) {
                touch($path);
            }
        }

        return $path;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function configureDatabase(string $connection, string $database, array $data): void
    {
        config(['database.default' => $connection]);

        $values = $connection === 'sqlite'
            ? ['database' => $database, 'prefix' => '']
            : [
                'host' => filled($data['db_host'] ?? null) ? $data['db_host'] : '127.0.0.1',
                'port' => (int) ($data['db_port'] ?? 3306),
                'database' => $database,
                'username' => (string) ($data['db_username'] ?? ''),
                'password' => (string) ($data['db_password'] ?? ''),
            ];

        foreach ($values as $key => $value) {
            config(["database.connections.{$connection}.{$key}" => $value]);
        }
    }

    /**
     * Intenta crear la base de datos MySQL si el usuario tiene permisos.
     *
     * @param  array<string, mixed>  $data
     */
    protected function ensureMysqlDatabase(array $data): void
    {
        $database = (string) ($data['db_database'] ?? '');
        if ($database === '') {
            return;
        }

        try {
            $pdo = new PDO(
                'mysql:host='.($data['db_host'] ?: '127.0.0.1').';port='.((int) ($data['db_port'] ?? 3306)),
                (string) ($data['db_username'] ?? ''),
                (string) ($data['db_password'] ?? ''),
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]
            );
            $pdo->exec('CREATE DATABASE IF NOT EXISTS `'.str_replace('`', '', $database).'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        } catch (Throwable) {
            // Si no hay permisos, el error de conexión de abajo dará el detalle.
        }
    }

    protected function assertDatabaseConnection(string $connection): void
    {
        try {
            DB::connection($connection)->getPdo();
        } catch (Throwable) {
            DB::purge($connection);
        }

        try {
            DB::connection($connection)->getPdo();
        } catch (Throwable $exception) {
            throw ValidationException::withMessages([
                'db_database' => 'No se pudo conectar a la base de datos: '.$exception->getMessage(),
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function writeEnvironment(array $data, string $connection, string $database, string $appKey): void
    {
        $values = [
            'APP_NAME' => (string) $data['app_name'],
            'APP_ENV' => (string) $data['environment'],
            'APP_KEY' => $appKey,
            'APP_DEBUG' => $data['environment'] === 'local' ? 'true' : 'false',
            'APP_URL' => (string) $data['app_url'],
            'APP_LOCALE' => 'es',
            'APP_FALLBACK_LOCALE' => 'es',
            'APP_FAKER_LOCALE' => 'es_ES',
            'DB_CONNECTION' => $connection,
        ];

        $values += $connection === 'sqlite'
            ? ['DB_DATABASE' => $database]
            : [
                'DB_HOST' => (string) ($data['db_host'] ?: '127.0.0.1'),
                'DB_PORT' => (string) ($data['db_port'] ?? 3306),
                'DB_DATABASE' => $database,
                'DB_USERNAME' => (string) ($data['db_username'] ?? ''),
                'DB_PASSWORD' => (string) ($data['db_password'] ?? ''),
            ];

        $isProductionHttps = $data['environment'] === 'production' && str_starts_with(strtolower((string) $data['app_url']), 'https://');

        $values += [
            'SESSION_DRIVER' => 'database',
            'SESSION_LIFETIME' => '120',
            'SESSION_SECURE_COOKIE' => $isProductionHttps ? 'true' : 'false',
            'QUEUE_CONNECTION' => 'database',
            'DB_QUEUE_RETRY_AFTER' => '1900',
            'CACHE_STORE' => 'database',
            'MAIL_MAILER' => 'log',
        ];

        $this->env->write($this->envPath(), $values);
    }
}
