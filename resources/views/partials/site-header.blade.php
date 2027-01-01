@php
    $isXmas = now()->month === 12 && now()->day < 31;
    $seriesContext = request()->routeIs('series.*', 'downloads.series');
    $docContext = request()->routeIs('documentales.*') || ($seriesContext && request()->query('genre') === 'documental');
    $movieContext = request()->routeIs('movies.*', 'movie.*', 'downloads.movie');
    $defaultCatalog = $seriesContext ? 'series' : 'movies';
    $membershipBadge = auth()->check() ? auth()->user()->membershipBadge() : null;
    $isMember = auth()->check() && auth()->user()->isMember();
    $homeUrl = ! empty($site['welcome_enabled']) ? route('discover') : route('home');
    $navigationLinks = [
        ['label' => 'Películas', 'url' => route('movies.index'), 'active' => $movieContext, 'icon' => 'film'],
        ['label' => 'Series', 'url' => route('series.index'), 'active' => $seriesContext && ! $docContext, 'icon' => 'rectangle-stack'],
        ['label' => 'Documentales', 'url' => route('documentales.index'), 'active' => $docContext, 'icon' => 'book-open'],
        ['label' => 'Colecciones', 'url' => route('collections.index'), 'active' => request()->routeIs('collections.*'), 'icon' => 'squares-2x2'],
        ['label' => 'Estrenos', 'url' => route('upcoming.index'), 'active' => request()->routeIs('upcoming.*'), 'icon' => 'sparkles'],
    ];
    $appPcLink = ['label' => 'App PC', 'url' => route('launcher.index'), 'active' => request()->routeIs('launcher.*'), 'icon' => 'computer-desktop'];
    $filterIcons = ['genres' => 'tag', 'years' => 'calendar-days'];
@endphp
<header @class(['site-header', 'site-header--home' => request()->routeIs('home', 'discover'), 'site-header--xmas' => $isXmas]) x-data="siteNavigation(@js($defaultCatalog))" @close-site-navigation.window="closeAll(false)" @keydown.escape.window="if (openMenu) closeDropdown(true)">
    <div class="site-shell site-header__inner">
        <a href="{{ $homeUrl }}" class="site-brand" x-ref="brand" aria-label="{{ $site['name'] }} — Inicio">@include('partials.site-brand')</a>
        <nav class="site-nav" aria-label="Navegación principal" @click.outside="if (openMenu) closeDropdown(true)">
            @foreach($navigationLinks as $link)
                <a href="{{ $link['url'] }}" @class(['site-nav__link', 'is-active' => $link['active']]) @if($link['active']) aria-current="page" @endif><x-dynamic-component :component="'heroicon-o-'.$link['icon']" class="size-4" aria-hidden="true" />{{ $link['label'] }}</a>
            @endforeach
            <div class="site-nav__disclosure">
                <button id="nav-genres-trigger" class="site-nav__link" type="button" aria-expanded="false" :aria-expanded="openMenu === 'genres'" aria-controls="nav-genres" @click="toggleDropdown('genres')" :class="{ 'is-open': openMenu === 'genres' }"><x-heroicon-o-tag class="size-4" aria-hidden="true" />Géneros<x-heroicon-o-chevron-down class="size-3.5" /></button>
                <div id="nav-genres" class="site-nav-panel" x-show="openMenu === 'genres'" x-cloak>
                    @include('partials.navigation-filter', ['kind' => 'genres', 'label' => 'Géneros', 'mobile' => false])
                </div>
            </div>
            <div class="site-nav__disclosure">
                <button id="nav-more-trigger" @class(['site-nav__link', 'is-active' => $appPcLink['active']]) type="button" aria-expanded="false" :aria-expanded="openMenu === 'more'" aria-controls="nav-more" @click="toggleDropdown('more')" :class="{ 'is-open': openMenu === 'more' }"><x-heroicon-o-ellipsis-horizontal-circle class="size-4" aria-hidden="true" />Más<x-heroicon-o-chevron-down class="size-3.5" /></button>
                <div id="nav-more" class="site-nav-panel" x-show="openMenu === 'more'" x-cloak>
                    <div style="display:flex;flex-direction:column;gap:12px;">
                        <a href="{{ $appPcLink['url'] }}" @class(['navigation-filter__all', 'is-active' => $appPcLink['active']]) style="justify-content:space-between;padding:10px 12px;border-radius:10px;background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.08);">
                            <span style="display:inline-flex;align-items:center;gap:8px;">
                                <x-heroicon-o-computer-desktop class="size-4" aria-hidden="true" />
                                <span><strong>App PC</strong> · Windows, macOS y Linux</span>
                            </span>
                            <x-heroicon-o-arrow-right class="size-4" />
                        </a>
                        @include('partials.navigation-filter', ['kind' => 'years', 'label' => 'Año', 'mobile' => false])
                    </div>
                </div>
            </div>
            @if(config('membership.show_membership_nav', true))
                <a href="{{ route('membership.index') }}" @class(['site-nav__membership', 'is-active' => request()->routeIs('membership.*')]) @if(request()->routeIs('membership.*')) aria-current="page" @endif>
                    <x-heroicon-s-star class="size-4" aria-hidden="true" />
                    <span>Membresía</span>
                </a>
            @endif
        </nav>
        <div class="site-header__actions">
            <button class="site-search-button site-search-button--icon" type="button" @click="requestSearch()" aria-label="Buscar películas y series" title="Buscar películas y series"><x-heroicon-o-magnifying-glass class="size-4" /></button>
            @auth
                @php($headerUser = auth()->user())
                @php($unreadRequestsCount = $headerUser->unreadNotifications()->where('type', \App\Notifications\ContentRequestAvailableNotification::class)->count())
                <div class="user-menu" x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false" @click.outside="open = false" @keydown.escape.window="open = false">
                    <button type="button" @class(['user-menu__trigger', 'user-menu__trigger--member' => $isMember]) @click="open = !open" :aria-expanded="open" aria-haspopup="menu" aria-label="Menú de usuario ({{ $headerUser->name }})">
                        <span class="user-menu__avatar">
                            @if($headerUser->avatar_url)
                                <img src="{{ $headerUser->avatar_url }}" alt="{{ $headerUser->name }}">
                            @else
                                <x-heroicon-o-user class="size-4" />
                            @endif
                        </span>
                        @if($unreadRequestsCount > 0)
                            <span class="user-menu__notif-dot" title="{{ $unreadRequestsCount }} pedido(s) disponible(s)" aria-hidden="true"></span>
                        @endif
                        @if($isMember)
                            <span class="user-menu__member-dot" title="Miembro {{ $membershipBadge['label'] }}">
                                <x-heroicon-s-star class="size-2.5" />
                            </span>
                        @endif
                        <x-heroicon-o-chevron-down class="size-3.5 user-menu__chevron" x-bind:class="{ 'is-open': open }" />
                    </button>

                    <div class="user-menu__panel" x-show="open" x-cloak x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 translate-y-1 scale-95" x-transition:enter-end="opacity-100 translate-y-0 scale-100" x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100 translate-y-0 scale-100" x-transition:leave-end="opacity-0 translate-y-1 scale-95" role="menu">
                        <div class="user-menu__header">
                            <form x-ref="headerAvatarForm" action="{{ route('account.avatar') }}" method="POST" enctype="multipart/form-data" class="user-menu__avatar-upload">
                                @csrf
                                <label class="user-menu__avatar-edit" title="Subir o cambiar foto de perfil">
                                    <input type="file" name="avatar" accept="image/png,image/jpeg,image/webp" class="sr-only" @change="$refs.headerAvatarForm.submit()">
                                    @if($headerUser->avatar_url)
                                        <img src="{{ $headerUser->avatar_url }}" alt="{{ $headerUser->name }}">
                                    @else
                                        <span>{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($headerUser->name, 0, 1)) }}</span>
                                    @endif
                                    <span class="user-menu__camera" aria-hidden="true">
                                        <x-heroicon-o-camera class="size-3" />
                                    </span>
                                </label>
                            </form>
                            <div class="user-menu__identity">
                                <strong>{{ $headerUser->name }}</strong>
                                @if($isMember)
                                    <span class="membership-badge membership-badge--{{ $membershipBadge['color'] }}">
                                        <x-heroicon-s-star class="size-2.5" />
                                        {{ $membershipBadge['label'] }}
                                    </span>
                                @else
                                    <small>Plan gratuito</small>
                                @endif
                            </div>
                        </div>

                        <div class="user-menu__items">
                            <a href="{{ route('account.list') }}" role="menuitem"><x-heroicon-o-bookmark class="size-4" /><span>Mi lista</span></a>
                            <a href="{{ route('account.recommendations') }}" role="menuitem"><x-heroicon-o-sparkles class="size-4" /><span>Para ti</span></a>
                            <a href="{{ route('account.membership') }}" role="menuitem"><x-heroicon-o-star class="size-4" /><span>Membresía</span></a>
                            <a href="{{ route('account.comments') }}" role="menuitem"><x-heroicon-o-chat-bubble-left class="size-4" /><span>Mis comentarios</span></a>
                            <a href="{{ route('account.requests') }}" role="menuitem">
                                <x-heroicon-o-inbox class="size-4" />
                                <span>Mis pedidos</span>
                                @if($unreadRequestsCount > 0)
                                    <span class="user-menu__badge">{{ $unreadRequestsCount }}</span>
                                @endif
                            </a>
                            @if($headerUser->is_admin)
                                <a href="{{ url('/admin') }}" role="menuitem"><x-heroicon-o-cog-6-tooth class="size-4" /><span>Panel Admin</span></a>
                            @endif
                        </div>

                        <div class="user-menu__footer">
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="user-menu__logout" role="menuitem">
                                    <x-heroicon-o-arrow-right-on-rectangle class="size-4" />
                                    <span>Cerrar sesión</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @else
                <div class="site-account-wrap">
                    <a class="site-account-link" href="{{ route('login') }}" rel="nofollow"><x-heroicon-o-user-circle class="size-5" />Acceder</a>
                    @unless(request()->routeIs('login', 'register'))
                        <aside class="register-callout"
                               aria-label="Invitación a registrarse"
                               x-data="{ open: false }"
                               x-init="setTimeout(() => { try { if (!localStorage.getItem('hide_register_callout')) open = true; } catch (e) { open = true; } }, 850)"
                               x-show="open"
                               x-cloak
                               x-transition:enter="transition ease-out duration-200"
                               x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                               x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                               x-transition:leave="transition ease-in duration-150"
                               x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                               x-transition:leave-end="opacity-0 translate-y-1 scale-95">
                            <span class="register-callout__arrow" aria-hidden="true">
                                <svg viewBox="0 0 36 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M6 30 C10 18, 18 12, 24 4" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>
                                    <path d="M17 6 L24.5 3.5 L26.5 11" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </span>
                            <div class="register-callout__card">
                                <button type="button"
                                        class="register-callout__close"
                                        aria-label="Cerrar aviso de registro"
                                        @click="open = false; try { localStorage.setItem('hide_register_callout', '1'); } catch (e) {}">
                                    <x-heroicon-o-x-mark class="size-3.5" />
                                </button>
                                <div class="register-callout__copy">
                                    <strong>¡Regístrate gratis!</strong>
                                    <p>Guarda tu lista, vota y solicita películas o series.</p>
                                </div>
                                <a class="register-callout__cta" href="{{ route('register') }}" rel="nofollow">
                                    <span>Crear cuenta</span>
                                    <x-heroicon-o-arrow-right class="size-3.5" aria-hidden="true" />
                                </a>
                            </div>
                        </aside>
                    @endunless
                </div>
            @endauth
            <button class="site-menu-toggle" type="button" x-ref="menuTrigger" @click="openMobile()" aria-label="Abrir menú" aria-controls="site-mobile-navigation" aria-haspopup="dialog" :aria-expanded="mobileOpen"><x-heroicon-o-bars-3 class="size-5" /></button>
        </div>
    </div>
    <dialog id="site-mobile-navigation" class="site-menu-dialog" x-ref="mobileDialog" aria-labelledby="site-menu-title" @cancel.prevent="closeMobile()" @close="mobileClosed()" @click="if ($event.target === $el) closeMobile()">
        <div class="site-menu-dialog__heading"><h2 id="site-menu-title">Explorar el catálogo</h2><button class="icon-button" type="button" @click="closeMobile()" aria-label="Cerrar menú" autofocus><x-heroicon-o-x-mark class="size-5" /></button></div>
        <nav class="site-menu-links" aria-label="Navegación móvil">
            <a href="{{ auth()->check() ? route('account.list') : route('login') }}">{{ auth()->check() ? 'Mi cuenta' : 'Acceder' }}@if($isMember)<span class="membership-badge membership-badge--{{ $membershipBadge['color'] }}">{{ $membershipBadge['label'] }}</span>@endif<x-heroicon-o-user-circle class="size-5" /></a>
            @if(auth()->check() && isset($unreadRequestsCount) && $unreadRequestsCount > 0)
                <a href="{{ route('account.requests') }}">Mis pedidos <span class="user-menu__badge">{{ $unreadRequestsCount }}</span><x-heroicon-o-inbox class="size-5" /></a>
            @endif
            @if(config('membership.show_membership_nav', true))
                <a class="site-menu-membership" href="{{ route('membership.index') }}">Membresía<x-heroicon-o-sparkles class="size-5" /></a>
            @endif
            @foreach($navigationLinks as $link)
                <a href="{{ $link['url'] }}" @class(['is-active' => $link['active']]) @if($link['active']) aria-current="page" @endif>{{ $link['label'] }}<x-dynamic-component :component="'heroicon-o-'.$link['icon']" class="size-5" /></a>
            @endforeach
            @foreach(['genres' => 'Géneros', 'years' => 'Año'] as $kind => $label)
                <div class="site-menu-section">
                    <button class="site-menu-section__trigger" type="button" aria-expanded="false" :aria-expanded="mobileSection === '{{ $kind }}'" aria-controls="mobile-{{ $kind }}" @click="mobileSection = mobileSection === '{{ $kind }}' ? null : '{{ $kind }}'">{{ $label }}<x-heroicon-o-chevron-down class="size-4" x-bind:class="{ 'is-rotated': mobileSection === '{{ $kind }}' }" /></button>
                    <div id="mobile-{{ $kind }}" x-show="mobileSection === '{{ $kind }}'" x-cloak>
                        @include('partials.navigation-filter', ['kind' => $kind, 'label' => $label, 'mobile' => true])
                    </div>
                </div>
            @endforeach
        </nav>
        <div class="site-menu-dialog__footer"><button class="site-search-button" type="button" @click="requestSearch()"><x-heroicon-o-magnifying-glass class="size-4" /> Buscar películas y series</button></div>
    </dialog>
    @if($isXmas)
        <div class="xmas-garland" aria-hidden="true">
            <ul class="xmas-lights">
                @for($i = 0; $i < 24; $i++)
                    <li class="xmas-light xmas-light--{{ $i % 4 }}"></li>
                @endfor
            </ul>
        </div>
    @endif
</header>
