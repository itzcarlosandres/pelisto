<!DOCTYPE html>
<html lang="es" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="{{ $site['theme_bg_color'] ?? '#080b11' }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $seo['title'] }}</title>
    <meta name="description" content="{{ $seo['description'] }}">
    <meta name="robots" content="{{ $seo['indexable'] ? 'index, follow' : 'noindex, follow' }}">
    <link rel="canonical" href="{{ $seo['canonical'] }}">
    <meta property="og:site_name" content="{{ $site['name'] }}">
    <meta property="og:type" content="{{ isset($movie) ? 'video.movie' : (isset($series) ? 'video.tv_show' : 'website') }}">
    <meta property="og:title" content="{{ $seo['title'] }}">
    <meta property="og:description" content="{{ $seo['description'] }}">
    <meta property="og:url" content="{{ $seo['canonical'] }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seo['title'] }}">
    <meta name="twitter:description" content="{{ $seo['description'] }}">
    @if($seo['image'])<meta property="og:image" content="{{ $seo['image'] }}"><meta name="twitter:image" content="{{ $seo['image'] }}">@endif
    @php($pwaTouchIcon = ! empty($site['pwa_icon']) ? asset('storage/'.$site['pwa_icon']) : ($site['favicon'] ? asset('storage/'.$site['favicon']) : asset('images/pwa-icon-192.png')))
    @if($site['favicon'])<link rel="icon" type="image/png" href="{{ asset('storage/'.$site['favicon']) }}">@else<link rel="icon" type="image/png" href="{{ asset('images/pwa-icon-192.png') }}">@endif
    <link rel="manifest" href="{{ route('seo.manifest') }}">
    <link rel="apple-touch-icon" href="{{ $pwaTouchIcon }}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    @if($seo['schema'])<script type="application/ld+json">{!! json_encode($seo['schema'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>@endif
    <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style id="cinema-theme-vars">
        :root {
            @if(!empty($site['theme_accent_color'])) --cinema-accent: {{ $site['theme_accent_color'] }}; @endif
            @if(!empty($site['theme_primary_color'])) --cinema-primary: {{ $site['theme_primary_color'] }}; @endif
            @if(!empty($site['theme_bg_color'])) --cinema-bg: {{ $site['theme_bg_color'] }}; @endif
            @if(!empty($site['theme_surface_color'])) --cinema-surface: {{ $site['theme_surface_color'] }}; @endif
            @if(!empty($site['theme_text_color'])) --cinema-text: {{ $site['theme_text_color'] }}; @endif
            @if(!empty($site['theme_muted_color'])) --cinema-muted: {{ $site['theme_muted_color'] }}; @endif
            @if(!empty($site['theme_btn_primary_bg'])) --cinema-btn-primary-bg: {{ $site['theme_btn_primary_bg'] }}; @endif
            @if(!empty($site['theme_btn_primary_text'])) --cinema-btn-primary-text: {{ $site['theme_btn_primary_text'] }}; @endif
            @if(!empty($site['theme_btn_secondary_bg'])) --cinema-btn-secondary-bg: {{ $site['theme_btn_secondary_bg'] }}; @endif
            @if(!empty($site['theme_btn_secondary_text'])) --cinema-btn-secondary-text: {{ $site['theme_btn_secondary_text'] }}; @endif
            @if(!empty($site['theme_meta_bg'])) --cinema-meta-bg: {{ $site['theme_meta_bg'] }}; @endif
            @if(!empty($site['theme_meta_text'])) --cinema-meta-text: {{ $site['theme_meta_text'] }}; @endif
            @if(!empty($site['theme_telegram_color'])) --cinema-telegram-color: {{ $site['theme_telegram_color'] }}; @endif
            --cinema-logo-height: {{ max(24, min(96, (int) ($site['logo_height'] ?? 36))) }}px;
            --cinema-logo-max-width: {{ max(120, min(420, (int) ($site['logo_max_width'] ?? 260))) }}px;
            --cinema-logo-radius: {{ max(0, min(24, (int) ($site['logo_radius'] ?? 0))) }}px;
        }
    </style>
    @stack('head')
    @if(!empty($site['custom_head_code']))
        {!! $site['custom_head_code'] !!}
    @endif
</head>
<body class="cinema-app" x-data="catalogSearch" @keydown.window.ctrl.k.prevent="openSearch()" @keydown.window.meta.k.prevent="openSearch()" @open-catalog-search.window="openSearch()">
    <a href="#contenido" class="skip-link">Saltar al contenido</a>
    @unless(\Illuminate\Support\Facades\View::hasSection('hide_header'))
        @include('partials.site-header')
    @endunless
    <main id="contenido">@yield('content')</main>
    @unless(\Illuminate\Support\Facades\View::hasSection('hide_footer'))
    <footer class="site-footer">
        <div class="site-footer__glow" aria-hidden="true"></div>
        <div class="site-shell">
            <div class="site-footer__grid">
                <div class="site-footer__identity">
                    <a class="site-brand" href="{{ route('home') }}">@include('partials.site-brand')</a>
                    <p class="site-footer__tagline">{{ $site['tagline'] }}</p>
                    <button type="button" class="site-footer__search-btn" @click="$dispatch('open-catalog-search')">
                        <x-heroicon-o-magnifying-glass class="size-4" />
                        <span>Buscar en el catálogo</span>
                        <kbd>Ctrl K</kbd>
                    </button>
                </div>

                <nav class="site-footer__columns" aria-label="Navegación del pie de página" x-data="{ openSection: 'catalog' }">
                    <div class="site-footer__col" :class="{ 'is-open': openSection === 'catalog' }">
                        <h2>Catálogo</h2>
                        <button type="button" class="site-footer__accordion-btn" @click="openSection = openSection === 'catalog' ? null : 'catalog'" :aria-expanded="openSection === 'catalog'" aria-controls="footer-col-catalog">
                            <span>Catálogo</span>
                            <x-heroicon-o-chevron-down class="size-4 site-footer__chevron" />
                        </button>
                        <div id="footer-col-catalog" class="site-footer__panel">
                            <ul>
                                <li><a href="{{ route('home') }}">Descubrir</a></li>
                                <li><a href="{{ route('movies.index') }}">Películas</a></li>
                                <li><a href="{{ route('series.index') }}">Series</a></li>
                                <li><a href="{{ route('movies.index', ['quality' => '2160p 4K']) }}">Cine en 4K</a></li>
                            </ul>
                        </div>
                    </div>
                    <div class="site-footer__col" :class="{ 'is-open': openSection === 'account' }">
                        <h2>Tu cuenta</h2>
                        <button type="button" class="site-footer__accordion-btn" @click="openSection = openSection === 'account' ? null : 'account'" :aria-expanded="openSection === 'account'" aria-controls="footer-col-account">
                            <span>Tu cuenta</span>
                            <x-heroicon-o-chevron-down class="size-4 site-footer__chevron" />
                        </button>
                        <div id="footer-col-account" class="site-footer__panel">
                            <ul>
                                <li><a href="{{ route('account.list') }}">Mi lista</a></li>
                                <li><a href="{{ route('account.recommendations') }}">Para ti</a></li>
                                <li><a href="{{ route('account.requests.create') }}">Solicitar título</a></li>
                                <li><a href="{{ route('membership.index') }}">Membresía</a></li>
                            </ul>
                        </div>
                    </div>
                </nav>
            </div>

            <div class="site-footer__bottom">
                <div class="site-footer__legal">
                    <span>© {{ now()->year }} {{ $site['name'] ?? 'PelículasTorrent' }}</span>
                    <span class="site-footer__dot" aria-hidden="true">·</span>
                    <span>{{ $site['footer'] }}</span>
                </div>
                <a href="#contenido" class="site-footer__top-btn" aria-label="Volver arriba">
                    <span>Subir</span>
                    <x-heroicon-o-arrow-up class="size-3.5" />
                </a>
            </div>
        </div>
    </footer>
    @endunless
    <dialog class="search-dialog" x-ref="searchDialog" aria-labelledby="search-dialog-title" @click="if ($event.target === $el) $el.close()" @keydown.escape.prevent.stop="$el.close()" @close="cancelSearch()">
        <h2 id="search-dialog-title" class="sr-only">Buscar en el catálogo</h2>
        <form class="search-dialog__input" @submit.prevent="runSearch()">
            <span class="search-dialog__icon" aria-hidden="true">
                <x-heroicon-o-magnifying-glass class="size-5" />
            </span>
            <label class="sr-only" for="global-search">Título de película o serie</label>
            <input id="global-search" x-ref="searchInput" x-model="query" @input.debounce.300ms="runSearch()" type="search" placeholder="Busca películas, series o documentales…" autocomplete="off">
            <button class="icon-button" type="button" x-show="query.length" @click="clearSearch()" aria-label="Limpiar búsqueda">
                <x-heroicon-o-x-mark class="size-4" />
            </button>
            <button class="search-dialog__close" type="button" @click="$refs.searchDialog.close()" aria-label="Cerrar búsqueda">
                <kbd>ESC</kbd>
            </button>
        </form>

        <div class="search-dialog__results" aria-live="polite" :aria-busy="loading">
            <div class="search-skeleton" x-show="loading" x-cloak aria-label="Buscando en el catálogo" aria-busy="true">
                <span class="sr-only">Buscando en el catálogo…</span>
                <div><i></i><span><b></b><em></em></span></div>
                <div><i></i><span><b></b><em></em></span></div>
                <div><i></i><span><b></b><em></em></span></div>
            </div>

            <p class="search-state search-state--error" x-show="error" x-text="error"></p>

            <div class="search-empty" x-show="!loading && !error && query.trim().length < 2">
                <p class="search-empty__hint">Escribe al menos 2 caracteres para buscar por título u original.</p>
                <div class="search-empty__shortcuts">
                    <span class="search-empty__label">Accesos rápidos</span>
                    <div class="search-empty__pills">
                        <a href="{{ route('movies.index') }}">Películas</a>
                        <a href="{{ route('series.index') }}">Series</a>
                        <a href="{{ route('documentales.index') }}">Documentales</a>
                        <a href="{{ route('movies.index', ['quality' => '2160p 4K']) }}">4K UHD</a>
                    </div>
                </div>
            </div>

            <div class="search-empty" x-show="!loading && !error && query.trim().length >= 2 && !results.length">
                <p class="search-empty__hint">No encontramos coincidencias para "<strong x-text="query.trim()"></strong>". Prueba con otro título.</p>
            </div>

            <div class="search-results-list" x-show="!loading && !error && results.length">
                <template x-for="result in results" :key="result.type + result.url">
                    <a class="search-result" :href="result.url">
                        <img :src="result.poster" alt="" loading="lazy">
                        <span class="search-result__body">
                            <strong x-text="result.title"></strong>
                            <small>
                                <span class="search-result__badge" x-text="result.type_label"></span>
                                <span class="search-result__year" x-text="result.year || 'Año N/D'"></span>
                            </small>
                        </span>
                        <span class="search-result__arrow" aria-hidden="true">
                            <x-heroicon-o-arrow-up-right class="size-4" />
                        </span>
                    </a>
                </template>
            </div>
        </div>

        <div class="search-dialog__footer">
            <span class="search-dialog__kbd-hints">
                <span><kbd>Ctrl</kbd> + <kbd>K</kbd> abrir</span>
                <span><kbd>Esc</kbd> cerrar</span>
            </span>
            <a class="search-dialog__all-link" x-show="query.trim().length >= 2" :href="'{{ route('movies.index') }}?q=' + encodeURIComponent(query.trim())">
                <span>Ver todos los resultados</span>
                <x-heroicon-o-arrow-right class="size-3.5" />
            </a>
        </div>
    </dialog>
    @if(!empty($site['telegram_channel_url']))
        <a class="home-telegram-fab" href="{{ $site['telegram_channel_url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $site['telegram_button_text'] ?? 'Únete a nuestro Telegram' }}" title="{{ $site['telegram_button_text'] ?? 'Únete a nuestro Telegram' }}">
            <span class="home-telegram-fab__pulse" aria-hidden="true"></span>
            <span class="home-telegram-fab__icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="currentColor" class="size-5"><path d="M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z"/></svg>
            </span>
            <span class="home-telegram-fab__label">{{ $site['telegram_button_text'] ?? 'Únete a Telegram' }}</span>
        </a>
    @endif
    @if(\App\Support\SeasonalTheme::isXmas())
        <div class="xmas-atmosphere" aria-hidden="true"></div>
        @foreach(['top', 'bottom'] as $sleighPos)
            <div class="xmas-sleigh xmas-sleigh--{{ $sleighPos }}" aria-hidden="true">
                <svg viewBox="0 0 220 56" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M58 34 C90 29, 125 28, 178 24" stroke="rgba(253, 224, 71, 0.45)" stroke-width="1" stroke-dasharray="2 2"/>
                    <path d="M12 44 C18 48, 46 48, 56 41 M20 44 L22 39 M44 44 L47 38" stroke="#FCD34D" stroke-width="2" stroke-linecap="round"/>
                    <path d="M16 32 C16 38, 22 41, 35 41 L50 41 C54 41, 57 36, 56 30 L45 32 C40 33, 27 33, 16 32 Z" fill="#DC2626"/>
                    <circle cx="34" cy="24" r="4.5" fill="#FDE68A"/>
                    <path d="M29 21 C31 15, 39 14, 42 19 L34 21 Z" fill="#EF4444"/>
                    <circle cx="43" cy="18.5" r="1.6" fill="#F8FAFC"/>
                    <path d="M25 32 C26 26, 39 26, 41 32 Z" fill="#B91C1C"/>
                    <g transform="translate(115, 14)">
                        <path d="M4 18 L18 16 L24 10 L27 11 L24 17 L28 24 M18 16 L20 26 M8 18 L5 26 M10 18 L12 26" stroke="#E2E8F0" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M24 10 L23 5 M25 8 L28 6" stroke="#FCD34D" stroke-width="1.3" stroke-linecap="round"/>
                    </g>
                    <g transform="translate(162, 10)">
                        <path d="M4 18 L18 16 L24 10 L27 11 L24 17 L28 24 M18 16 L20 26 M8 18 L5 26 M10 18 L12 26" stroke="#F8FAFC" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M24 10 L23 5 M25 8 L28 6" stroke="#FCD34D" stroke-width="1.3" stroke-linecap="round"/>
                        <circle cx="28" cy="11.2" r="1.8" fill="#EF4444"/>
                    </g>
                    <circle cx="6" cy="36" r="1.2" fill="#FDE68A" opacity="0.8"/>
                    <circle cx="2" cy="40" r="0.9" fill="#FDE68A" opacity="0.5"/>
                    <circle cx="96" cy="28" r="1" fill="#F8FAFC" opacity="0.5"/>
                </svg>
            </div>
        @endforeach
        <canvas id="xmas-snow-canvas" class="xmas-snow" aria-hidden="true"></canvas>
        <script>
            (() => {
                if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                const canvas = document.getElementById('xmas-snow-canvas');
                if (!canvas) return;
                const ctx = canvas.getContext('2d');
                if (!ctx) return;

                let w = 0, h = 0, raf = 0;
                const count = window.innerWidth < 768 ? 18 : 34;
                const flakes = [];

                const resize = () => {
                    w = canvas.width = window.innerWidth;
                    h = canvas.height = window.innerHeight;
                };
                resize();
                window.addEventListener('resize', resize, { passive: true });

                for (let i = 0; i < count; i++) {
                    flakes.push({
                        x: Math.random() * w,
                        y: Math.random() * h,
                        r: 1.1 + Math.random() * 2.1,
                        vy: 0.35 + Math.random() * 0.65,
                        vx: (Math.random() - 0.5) * 0.3,
                        a: 0.18 + Math.random() * 0.42,
                        phase: Math.random() * Math.PI * 2,
                    });
                }

                const draw = () => {
                    if (document.hidden) {
                        raf = requestAnimationFrame(draw);
                        return;
                    }
                    ctx.clearRect(0, 0, w, h);
                    for (const f of flakes) {
                        f.phase += 0.012;
                        f.y += f.vy;
                        f.x += f.vx + Math.sin(f.phase) * 0.25;
                        if (f.y > h + 6) {
                            f.y = -6;
                            f.x = Math.random() * w;
                        }
                        if (f.x > w + 6) f.x = -6;
                        if (f.x < -6) f.x = w + 6;
                        ctx.beginPath();
                        ctx.arc(f.x, f.y, f.r, 0, Math.PI * 2);
                        ctx.fillStyle = `rgba(241, 245, 249, ${f.a})`;
                        ctx.fill();
                    }
                    raf = requestAnimationFrame(draw);
                };
                raf = requestAnimationFrame(draw);
            })();
        </script>
    @endif
    @if(\App\Support\SeasonalTheme::isNewYear())
        @include('partials.new-year-welcome')
    @endif
    <aside id="pwa-install-banner" class="pwa-install-banner" role="region" aria-label="Instalar aplicación" hidden>
        <img src="{{ $pwaTouchIcon }}" alt="" class="pwa-install-banner__icon" width="38" height="38">
        <div class="pwa-install-banner__copy">
            <strong>Instalar {{ $site['name'] }}</strong>
            <span>Acceso rápido desde tu pantalla</span>
        </div>
        <button type="button" class="pwa-install-banner__cta" data-pwa-install-btn>Instalar</button>
        <button type="button" class="pwa-install-banner__close" data-pwa-install-dismiss aria-label="Cerrar aviso">
            <x-heroicon-o-x-mark class="size-4" />
        </button>
    </aside>

    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('{{ asset('sw.js') }}').catch(() => {});
            });
        }

        (() => {
            const banner = document.getElementById('pwa-install-banner');
            const dismissKey = 'pm_pwa_banner_dismissed';
            let deferredPrompt = null;

            const isDismissed = () => {
                try {
                    const until = Number(localStorage.getItem(dismissKey) || 0);
                    return until > Date.now();
                } catch (e) {
                    return false;
                }
            };

            const isStandalone = window.matchMedia && window.matchMedia('(display-mode: standalone)').matches;

            const hideBanner = () => {
                if (!banner) return;
                banner.classList.remove('is-visible');
                window.setTimeout(() => {
                    banner.hidden = true;
                }, 200);
            };

            window.addEventListener('beforeinstallprompt', (event) => {
                if (window.innerWidth <= 768) {
                    return;
                }
                event.preventDefault();
                deferredPrompt = event;
                if (banner && !isStandalone && !isDismissed()) {
                    banner.hidden = false;
                    requestAnimationFrame(() => banner.classList.add('is-visible'));
                }
            });

            window.addEventListener('appinstalled', () => {
                deferredPrompt = null;
                hideBanner();
            });

            document.addEventListener('click', async (event) => {
                if (event.target.closest('[data-pwa-install-dismiss]')) {
                    try {
                        localStorage.setItem(dismissKey, String(Date.now() + 7 * 86400 * 1000));
                    } catch (e) {}
                    hideBanner();
                    return;
                }

                const btn = event.target.closest('[data-pwa-install-btn]');
                if (!btn || !deferredPrompt) return;
                deferredPrompt.prompt();
                try {
                    await deferredPrompt.userChoice;
                } catch (e) {}
                deferredPrompt = null;
                hideBanner();
            });
        })();
    </script>
</body>
</html>
