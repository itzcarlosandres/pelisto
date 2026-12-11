@extends('install.layout')
@section('title', 'Instalar el proyecto')
@section('heading', 'Pon en marcha tu catálogo')
@section('subheading', 'Completa estos datos y el instalador creará la base de datos, las tablas y tu usuario administrador.')

@section('content')
<form class="install-card" method="POST" action="{{ route('install.store') }}">
    @csrf

    <section class="install-section">
        <h2>1. Requisitos del servidor</h2>
        <ul class="install-checks">
            @foreach($requirements as $requirement)
                <li class="{{ $requirement['ok'] ? 'is-ok' : ($requirement['blocking'] ? 'is-error' : 'is-warning') }}">
                    <span class="install-check-icon" aria-hidden="true">{{ $requirement['ok'] ? '✓' : '!' }}</span>
                    <span>{{ $requirement['label'] }}@if($requirement['hint'])<small>{{ $requirement['hint'] }}</small>@endif</span>
                </li>
            @endforeach
        </ul>
    </section>

    <section class="install-section">
        <h2>2. El sitio</h2>
        <div class="install-grid">
            <label>Nombre del sitio
                <input name="app_name" value="{{ old('app_name', 'PelículasTorrent') }}" required maxlength="100">
            </label>
            <label>URL del sitio
                <input name="app_url" type="url" value="{{ old('app_url', request()->getSchemeAndHttpHost()) }}" required maxlength="255" placeholder="https://tudominio.com">
            </label>
            <label>Entorno
                <select name="environment">
                    <option value="local" @selected(old('environment', 'local') === 'local')>Desarrollo (local)</option>
                    <option value="production" @selected(old('environment') === 'production')>Producción</option>
                </select>
            </label>
        </div>
    </section>

    <section class="install-section">
        <h2>3. Base de datos</h2>
        <div class="install-grid">
            <label>Motor
                <select name="db_connection">
                    <option value="mysql" @selected(old('db_connection', 'mysql') === 'mysql')>MySQL / MariaDB</option>
                    <option value="sqlite" @selected(old('db_connection') === 'sqlite')>SQLite</option>
                </select>
            </label>
            <label>Servidor
                <input name="db_host" value="{{ old('db_host', '127.0.0.1') }}" maxlength="255">
            </label>
            <label>Puerto
                <input name="db_port" type="number" min="1" max="65535" value="{{ old('db_port', 3306) }}">
            </label>
            <label>Base de datos
                <input name="db_database" value="{{ old('db_database') }}" maxlength="255" placeholder="peliculastorrent">
            </label>
            <label>Usuario
                <input name="db_username" value="{{ old('db_username') }}" maxlength="255" autocomplete="off">
            </label>
            <label>Contraseña
                <input name="db_password" type="password" maxlength="255" autocomplete="new-password">
            </label>
        </div>
        <p class="install-hint">Con SQLite, escribe la ruta del archivo en «Base de datos» (vacío = <code>database/database.sqlite</code>) y se ignoran servidor, puerto y credenciales.</p>
    </section>

    <section class="install-section">
        <h2>4. Administrador</h2>
        <div class="install-grid">
            <label>Nombre
                <input name="admin_name" value="{{ old('admin_name') }}" required maxlength="80" autocomplete="name">
            </label>
            <label>Correo
                <input name="admin_email" type="email" value="{{ old('admin_email') }}" required maxlength="255" autocomplete="email">
            </label>
            <label>Contraseña
                <input name="admin_password" type="password" required minlength="12" maxlength="128" autocomplete="new-password">
            </label>
            <label>Repite la contraseña
                <input name="admin_password_confirmation" type="password" required minlength="12" maxlength="128" autocomplete="new-password">
            </label>
        </div>
        <p class="install-hint">Mínimo 12 caracteres. Este usuario tendrá acceso total al panel de administración.</p>
    </section>

    <div class="install-actions">
        <button class="install-submit" type="submit" @disabled($hasBlockingRequirements)>Instalar ahora</button>
        @if($hasBlockingRequirements)
            <p>Corrige los requisitos marcados en rojo para continuar.</p>
        @else
            <p>Se crearán las tablas y el administrador. Los datos existentes no se borran.</p>
        @endif
    </div>
</form>
@endsection
