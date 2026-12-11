@php
    $seriesContext = request()->routeIs('series.*', 'downloads.series');
    $movieContext = request()->routeIs('movies.*', 'movie.*', 'downloads.movie');
    $defaultCatalog = $seriesContext ? 'series' : 'movies';
    $membershipBadge = auth()->check() ? auth()->user()->membershipBadge() : null;
    $isMember = auth()->check() && auth()->user()->isMember();
    $homeUrl = ! empty($site['welcome_enabled']) ? route('discover') : route('home');
    $navigationLinks = [
        ['label' => 'Descubrir', 'url' => $homeUrl, 'active' => request()->routeIs('home', 'discover'), 'icon' => 'home'],
        ['label' => 'Películas', 'url' => route('movies.index'), 'active' => $movieContext, 'icon' => 'film'],
        ['label' => 'Series', 'url' => route('series.index'), 'active' => $seriesContext, 'icon' => 'rectangle-stack'],
    ];
    $filterIcons = ['genres' => 'tag', 'qualities' => 'sparkles'];
@endphp
<header @class(['site-header', 'site-header--home' => request()->routeIs('home')]) x-data="siteNavigation(@js($defaultCatalog))" @close-site-navigation.window="closeAll(false)" @keydown.escape.window="if (openMenu) closeDropdown(true)">
    <div class="site-shell site-header__inner">
        <a href="{{ $homeUrl }}" class="site-brand" x-ref="brand" aria-label="{{ $site['name'] }} — Inicio">@include('partials.site-brand')</a>
        <nav class="site-nav" aria-label="Navegación principal" @click.outside="if (openMenu) closeDropdown(true)">
            @foreach($navigationLinks as $link)
                <a href="{{ $link['url'] }}" @class(['site-nav__link', 'is-active' => $link['active']]) @if($link['active']) aria-current="page" @endif><x-dynamic-component :component="'heroicon-o-'.$link['icon']" class="size-4" aria-hidden="true" />{{ $link['label'] }}</a>
            @endforeach
            @foreach(['genres' => 'Géneros', 'qualities' => 'Calidades'] as $kind => $label)
                <div class="site-nav__disclosure">
                    <button id="nav-{{ $kind }}-trigger" class="site-nav__link" type="button" aria-expanded="false" :aria-expanded="openMenu === '{{ $kind }}'" aria-controls="nav-{{ $kind }}" @click="toggleDropdown('{{ $kind }}')" :class="{ 'is-open': openMenu === '{{ $kind }}' }"><x-dynamic-component :component="'heroicon-o-'.$filterIcons[$kind]" class="size-4" aria-hidden="true" />{{ $label }}<x-heroicon-o-chevron-down class="size-3.5" /></button>
                    <div id="nav-{{ $kind }}" class="site-nav-panel" x-show="openMenu === '{{ $kind }}'" x-cloak>
                        @include('partials.navigation-filter', ['kind' => $kind, 'label' => $label, 'mobile' => false])
                    </div>
                </div>
            @endforeach
            <a href="{{ route('membership.index') }}" @class(['site-nav__membership', 'is-active' => request()->routeIs('membership.*')]) @if(request()->routeIs('membership.*')) aria-current="page" @endif>
                <x-heroicon-s-star class="size-4" aria-hidden="true" />
                <span>Membresía</span>
            </a>
        </nav>
        <div class="site-header__actions">
            <button class="site-search-button site-search-button--icon" type="button" @click="requestSearch()" aria-label="Buscar películas y series" title="Buscar películas y series"><x-heroicon-o-magnifying-glass class="size-4" /></button>
            <a class="site-account-link" href="{{ auth()->check() ? route('account.list') : route('login') }}"><x-heroicon-o-user-circle class="size-5" />{{ auth()->check() ? 'Mi cuenta' : 'Acceder' }}@if($isMember)<span class="membership-badge membership-badge--{{ $membershipBadge['color'] }}">{{ $membershipBadge['label'] }}</span>@endif</a>
            <button class="site-menu-toggle" type="button" x-ref="menuTrigger" @click="openMobile()" aria-label="Abrir menú" aria-controls="site-mobile-navigation" aria-haspopup="dialog" :aria-expanded="mobileOpen"><x-heroicon-o-bars-3 class="size-5" /></button>
        </div>
    </div>
    <dialog id="site-mobile-navigation" class="site-menu-dialog" x-ref="mobileDialog" aria-labelledby="site-menu-title" @cancel.prevent="closeMobile()" @close="mobileClosed()" @click="if ($event.target === $el) closeMobile()">
        <div class="site-menu-dialog__heading"><h2 id="site-menu-title">Explorar el catálogo</h2><button class="icon-button" type="button" @click="closeMobile()" aria-label="Cerrar menú" autofocus><x-heroicon-o-x-mark class="size-5" /></button></div>
        <nav class="site-menu-links" aria-label="Navegación móvil">
            <a href="{{ auth()->check() ? route('account.list') : route('login') }}">{{ auth()->check() ? 'Mi cuenta' : 'Acceder' }}@if($isMember)<span class="membership-badge membership-badge--{{ $membershipBadge['color'] }}">{{ $membershipBadge['label'] }}</span>@endif<x-heroicon-o-user-circle class="size-5" /></a>
            <a class="site-menu-membership" href="{{ route('membership.index') }}">Membresía<x-heroicon-o-sparkles class="size-5" /></a>
            @foreach($navigationLinks as $link)
                <a href="{{ $link['url'] }}" @class(['is-active' => $link['active']]) @if($link['active']) aria-current="page" @endif>{{ $link['label'] }}<x-dynamic-component :component="'heroicon-o-'.$link['icon']" class="size-5" /></a>
            @endforeach
            @foreach(['genres' => 'Géneros', 'qualities' => 'Calidades'] as $kind => $label)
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
</header>
