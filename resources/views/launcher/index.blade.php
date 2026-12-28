@extends('layouts.app')

@section('content')
<section class="launcher-page">
    <div class="site-shell launcher-hero">
        <div class="launcher-hero__copy">
            <div class="launcher-brand-badge">
                <img src="{{ asset('images/launcher-icon.png') }}" alt="{{ $site['name'] }} Launcher" width="44" height="44">
                <div>
                    <strong>{{ $site['name'] }} Launcher</strong>
                    <span>Versión {{ $version }} · Windows 10 / 11 (64-bit)</span>
                </div>
            </div>

            <h1>Tu catálogo de cine y series, directo en tu escritorio.</h1>
            <p class="launcher-hero__lead">
                Explora {{ number_format($moviesCount + $seriesCount) }} películas y series sin abrir el navegador. Descarga torrents con motor integrado, recibe avisos de estrenos en Windows y busca en segundos con <kbd>Ctrl</kbd>+<kbd>K</kbd>.
            </p>

            <div class="launcher-hero__actions">
                <a class="launcher-btn launcher-btn--primary" href="{{ $downloadUrl }}" target="_blank" rel="noopener noreferrer">
                    <x-heroicon-o-arrow-down-tray class="size-5" />
                    <span>Descargar para Windows</span>
                    <small>v{{ $version }}</small>
                </a>
                <a class="launcher-btn launcher-btn--ghost" href="{{ auth()->check() ? route('account.devices') : route('login', ['return' => '/mi-cuenta/dispositivos']) }}">
                    <x-heroicon-o-link class="size-4" />
                    <span>Vincular dispositivo</span>
                </a>
            </div>

            <dl class="launcher-meta">
                <div>
                    <dt>Instalación</dt>
                    <dd>Instalador oficial (.exe / .msi)</dd>
                </div>
                <div>
                    <dt>Motor integrado</dt>
                    <dd>Descargas sin cliente externo</dd>
                </div>
                <div>
                    <dt>Actualizaciones</dt>
                    <dd>Automáticas desde la app</dd>
                </div>
            </dl>
        </div>

        <div class="launcher-hero__media">
            <div class="launcher-window">
                <div class="launcher-window__bar" aria-hidden="true">
                    <span></span><span></span><span></span>
                    <small>{{ $site['name'] }} — v{{ $version }}</small>
                </div>
                <img src="{{ asset('images/launcher/launcher-home.png') }}" alt="Vista principal de {{ $site['name'] }} Launcher mostrando el catálogo y calidades disponibles" width="1280" height="800" loading="eager">
            </div>
        </div>
    </div>

    <div class="site-shell launcher-features">
        <div class="launcher-section-head">
            <h2>Diseñado para descargar rápido, sin ruido</h2>
            <p>Todo lo que usas en la web, optimizado para escritorio con controles nativos de Windows.</p>
        </div>

        <div class="launcher-features__grid">
            <article class="launcher-feature">
                <div class="launcher-feature__icon"><x-heroicon-o-arrow-down-circle class="size-5" /></div>
                <h3>Motor BitTorrent integrado</h3>
                <p>Inicia, pausa, reanuda o abre la carpeta de tus descargas directamente dentro del launcher, sin configurar programas externos.</p>
            </article>
            <article class="launcher-feature">
                <div class="launcher-feature__icon"><x-heroicon-o-magnifying-glass class="size-5" /></div>
                <h3>Buscador instantáneo Ctrl+K</h3>
                <p>Filtra al instante por película, serie, calidad (4K, 1080p, 720p), idioma (Latino, Castellano, VOSE), año o género.</p>
            </article>
            <article class="launcher-feature">
                <div class="launcher-feature__icon"><x-heroicon-o-bell-alert class="size-5" /></div>
                <h3>Alertas nativas en Windows</h3>
                <p>Recibe notificaciones con carátula cuando llegan nuevos estrenos y mantén el launcher en segundo plano junto al reloj.</p>
            </article>
            <article class="launcher-feature">
                <div class="launcher-feature__icon"><x-heroicon-o-device-phone-mobile class="size-5" /></div>
                <h3>Vinculación en 1 clic</h3>
                <p>Conecta tu PC con tu cuenta mediante código seguro desde <a href="{{ route('account.devices') }}">Dispositivos</a> para sincronizar tu biblioteca y pedidos.</p>
            </article>
        </div>
    </div>

    <div class="site-shell launcher-steps">
        <div class="launcher-steps__box">
            <div>
                <h2>En marcha en menos de un minuto</h2>
                <p>Instalación limpia, actualización automática y acceso completo a tu catálogo.</p>
            </div>
            <ol class="launcher-steps__list">
                <li>
                    <span>01</span>
                    <div>
                        <strong>Descarga el instalador</strong>
                        <p>Obtén la última versión oficial para Windows 10 u 11 (64-bit).</p>
                    </div>
                </li>
                <li>
                    <span>02</span>
                    <div>
                        <strong>Vincula tu cuenta</strong>
                        <p>Inicia sesión desde el navegador en un clic o con tu correo.</p>
                    </div>
                </li>
                <li>
                    <span>03</span>
                    <div>
                        <strong>Elige calidad y descarga</strong>
                        <p>Selecciona 4K, 1080p o 720p y guarda directo en tu carpeta.</p>
                    </div>
                </li>
            </ol>
            <div class="launcher-steps__cta">
                <a class="launcher-btn launcher-btn--primary" href="{{ $downloadUrl }}" target="_blank" rel="noopener noreferrer">
                    <x-heroicon-o-arrow-down-tray class="size-5" />
                    <span>Descargar Launcher v{{ $version }}</span>
                </a>
                <a class="launcher-btn launcher-btn--ghost" href="{{ $repoUrl }}" target="_blank" rel="noopener noreferrer">
                    <span>Ver lanzamientos en GitHub</span>
                    <x-heroicon-o-arrow-top-right-on-square class="size-4" />
                </a>
            </div>
        </div>
    </div>
</section>
@endsection
