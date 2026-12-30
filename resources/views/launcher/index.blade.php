@extends('layouts.app')

@section('content')
<section class="launcher-page"
         x-data="{
            shown: false,
            os: (/Mac|iPhone|iPad/i.test(navigator.platform || navigator.userAgent) && {{ ! empty($macosUrl) ? 'true' : 'false' }})
                ? 'macos'
                : ((/Linux|X11/i.test(navigator.platform || navigator.userAgent) && !/Android/i.test(navigator.userAgent) && {{ ! empty($linuxUrl) || ! empty($linuxDebUrl) ? 'true' : 'false' }})
                    ? 'linux'
                    : 'windows'),
            urls: {
                windows: @js($downloadUrl),
                macos: @js($macosUrl ?: $downloadUrl),
                linux: @js($linuxUrl ?: ($linuxDebUrl ?: $downloadUrl))
            },
            labels: {
                windows: 'Descargar para Windows',
                macos: 'Descargar para macOS',
                linux: 'Descargar para Linux'
            },
            badges: {
                windows: 'Windows',
                macos: 'macOS',
                linux: 'Linux'
            }
         }"
         x-init="requestAnimationFrame(() => shown = true)"
         :class="{ 'is-ready': shown }">
    <div class="launcher-ambient" aria-hidden="true"></div>

    <div class="site-shell launcher-hero">
        <div class="launcher-hero__copy">
            <div class="launcher-brand-badge launcher-reveal" style="--d: 0ms;">
                <img src="{{ asset('images/launcher-icon.png') }}" alt="{{ $site['name'] }} Launcher" width="36" height="36">
                <span>{{ $site['name'] }} para <span x-text="badges[os]">Windows</span> · v{{ $version }}</span>
            </div>

            <h1 class="launcher-reveal" style="--d: 70ms;">Cine y series en tu escritorio, sin navegador.</h1>
            <p class="launcher-hero__lead launcher-reveal" style="--d: 140ms;">
                {{ number_format($moviesCount + $seriesCount) }} títulos con motor torrent integrado, buscador <kbd>Ctrl</kbd>+<kbd>K</kbd> y avisos nativos de estrenos.
            </p>

            <div class="launcher-hero__actions launcher-reveal" style="--d: 210ms;">
                <a class="launcher-btn launcher-btn--primary" :href="urls[os]" href="{{ $downloadUrl }}" target="_blank" rel="noopener noreferrer">
                    <x-heroicon-o-arrow-down-tray class="size-4" />
                    <span x-text="labels[os]">Descargar para Windows</span>
                    <small>v{{ $version }}</small>
                </a>
                <a class="launcher-btn launcher-btn--ghost" href="{{ auth()->check() ? route('account.devices') : route('login', ['return' => '/mi-cuenta/dispositivos']) }}">
                    <span>Vincular dispositivo</span>
                    <x-heroicon-o-arrow-right class="size-4" />
                </a>
            </div>

            <div class="launcher-os-pills launcher-reveal" style="--d: 260ms;" role="group" aria-label="Descargas por sistema operativo">
                <a href="{{ $downloadUrl }}" target="_blank" rel="noopener noreferrer" class="launcher-os-pill" :class="{ 'is-current': os === 'windows' }">
                    <strong>Windows</strong>
                    <span>.exe</span>
                </a>
                @if(! empty($macosUrl))
                    <a href="{{ $macosUrl }}" target="_blank" rel="noopener noreferrer" class="launcher-os-pill" :class="{ 'is-current': os === 'macos' }">
                        <strong>macOS</strong>
                        <span>.dmg</span>
                    </a>
                @endif
                @if(! empty($linuxUrl))
                    <a href="{{ $linuxUrl }}" target="_blank" rel="noopener noreferrer" class="launcher-os-pill" :class="{ 'is-current': os === 'linux' }">
                        <strong>Linux</strong>
                        <span>.AppImage</span>
                    </a>
                @endif
                @if(! empty($linuxDebUrl) && $linuxDebUrl !== $linuxUrl)
                    <a href="{{ $linuxDebUrl }}" target="_blank" rel="noopener noreferrer" class="launcher-os-pill" :class="{ 'is-current': os === 'linux' }">
                        <strong>Debian / Ubuntu</strong>
                        <span>.deb</span>
                    </a>
                @endif
            </div>

            <p class="launcher-footnote launcher-reveal" style="--d: 300ms;">
                Compatible con Windows 10/11, macOS (Apple Silicon) y Linux 64-bit · Actualización automática
            </p>
        </div>

        <div class="launcher-hero__media launcher-reveal" style="--d: 160ms;">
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
            <h2>Todo lo esencial, en una app nativa</h2>
            <p>Rápida al abrir, silenciosa en segundo plano.</p>
        </div>

        <div class="launcher-features__grid">
            <article class="launcher-feature">
                <div class="launcher-feature__icon"><x-heroicon-o-arrow-down-circle class="size-5" /></div>
                <h3>Motor torrent integrado</h3>
                <p>Descarga, pausa o reanuda desde la misma ventana sin clientes externos.</p>
            </article>
            <article class="launcher-feature">
                <div class="launcher-feature__icon"><x-heroicon-o-magnifying-glass class="size-5" /></div>
                <h3>Buscador Ctrl+K</h3>
                <p>Filtra en milisegundos por calidad, idioma, año o género.</p>
            </article>
            <article class="launcher-feature">
                <div class="launcher-feature__icon"><x-heroicon-o-bell-alert class="size-5" /></div>
                <h3>Avisos en tu escritorio</h3>
                <p>Notificaciones nativas con carátula cada vez que llega un estreno.</p>
            </article>
            <article class="launcher-feature">
                <div class="launcher-feature__icon"><x-heroicon-o-device-phone-mobile class="size-5" /></div>
                <h3>Vinculación en 1 clic</h3>
                <p>Sincroniza tu lista y pedidos desde <a href="{{ route('account.devices') }}">Dispositivos</a>.</p>
            </article>
        </div>
    </div>

    <div class="site-shell launcher-steps">
        <div class="launcher-steps__bar">
            <ol class="launcher-steps__list">
                <li>
                    <span>01</span>
                    <div>
                        <strong>Descarga el instalador</strong>
                        <p>Instalador oficial para Windows, macOS o Linux.</p>
                    </div>
                </li>
                <li>
                    <span>02</span>
                    <div>
                        <strong>Vincula tu cuenta</strong>
                        <p>Autoriza tu PC en segundos desde el navegador.</p>
                    </div>
                </li>
                <li>
                    <span>03</span>
                    <div>
                        <strong>Elige y descarga</strong>
                        <p>Selecciona 4K, 1080p o 720p directo a tu carpeta.</p>
                    </div>
                </li>
            </ol>
            <div class="launcher-steps__cta">
                <a class="launcher-btn launcher-btn--primary" href="{{ $downloadUrl }}" target="_blank" rel="noopener noreferrer">
                    <x-heroicon-o-arrow-down-tray class="size-4" />
                    <span>Descargar v{{ $version }}</span>
                </a>
                <a class="launcher-btn launcher-btn--ghost" href="{{ $repoUrl }}" target="_blank" rel="noopener noreferrer">
                    <span>GitHub</span>
                    <x-heroicon-o-arrow-top-right-on-square class="size-4" />
                </a>
            </div>
        </div>
    </div>
</section>
@endsection
