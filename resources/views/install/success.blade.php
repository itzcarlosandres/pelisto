@extends('install.layout')
@section('title', 'Instalación completada')
@section('heading', '¡Todo listo!')
@section('subheading', 'El proyecto quedó instalado y ya puedes entrar al panel de administración.')

@section('content')
<div class="install-card install-success">
    <span class="install-success__icon" aria-hidden="true">✓</span>
    <h2>Instalación completada</h2>
    <p>Se creó el usuario administrador <strong>{{ $admin->email }}</strong>. El instalador se ha desactivado automáticamente para que nadie más pueda ejecutarlo.</p>
    <p>Para que las importaciones y tareas programadas funcionen en segundo plano, deja corriendo <code>php artisan queue:work</code> y el planificador (<code>php artisan schedule:work</code> o un cron con <code>schedule:run</code>).</p>
    <div class="install-links">
        <a class="is-primary" href="{{ $siteUrl }}/admin" target="_blank" rel="noopener">Abrir el panel</a>
        <a href="{{ $siteUrl }}" target="_blank" rel="noopener">Ver el sitio</a>
    </div>
</div>
@endsection
