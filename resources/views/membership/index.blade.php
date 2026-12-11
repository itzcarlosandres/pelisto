@extends('layouts.app')
@section('content')
<div class="site-shell membership-page">
    <header class="membership-hero">
        <span class="membership-hero__eyebrow">Membresía</span>
        <h1>Más cine, menos espera.</h1>
        <p>Apoya el catálogo y desbloquea extras en tu cuenta: enlaces de descarga directa, insignia de miembro y prioridad en tus pedidos de contenido.</p>
        <div class="membership-hero__actions">
            @auth
                <a class="series-button series-button--primary" href="{{ route('account.membership') }}">Ver mi membresía</a>
            @else
                <a class="series-button series-button--primary" href="{{ route('register') }}">Crear cuenta</a>
                <a class="series-button series-button--secondary" href="{{ route('login') }}">Ya tengo cuenta</a>
            @endauth
        </div>
    </header>

    <section aria-labelledby="membership-tiers-title">
        <div class="section-heading"><h2 id="membership-tiers-title">Niveles</h2></div>
        <div class="membership-tiers">
            @foreach($tiers as $tier => $tierConfig)
                <article class="membership-tier {{ $tier === 'supporter' ? 'membership-tier--featured' : '' }}">
                    <div class="membership-tier__head">
                        <h2>{{ $tierConfig['label'] }}</h2>
                        <span class="membership-tier__price">{{ $tier === 'free' ? 'Gratis' : 'Código / invitación' }}</span>
                    </div>
                    <ul>
                        @if($tier === 'free')
                            <li><x-heroicon-o-check class="size-4" />Catálogo completo, magnet y archivo .torrent</li>
                            <li><x-heroicon-o-check class="size-4" />Mi lista, comentarios, valoraciones y pedidos</li>
                            <li><x-heroicon-o-check class="size-4" />Recomendaciones personalizadas</li>
                        @else
                            @foreach($tierConfig['benefits'] as $benefit)
                                <li><x-heroicon-o-check class="size-4" />{{ $benefits[$benefit] ?? $benefit }}</li>
                            @endforeach
                        @endif
                    </ul>
                </article>
            @endforeach
        </div>
    </section>

    <section aria-labelledby="membership-plans-title">
        <div class="section-heading"><h2 id="membership-plans-title">Planes</h2></div>
        <div class="membership-plans">
            @foreach(config('membership.plans', []) as $key => $plan)
                <article class="membership-plan {{ $plan['tier'] === 'premium' ? 'membership-plan--featured' : '' }}">
                    <span class="membership-badge membership-badge--{{ config('membership.tiers.'.$plan['tier'].'.badge_color', 'gray') }}">{{ config('membership.tiers.'.$plan['tier'].'.label', $plan['tier']) }}</span>
                    <h3>{{ $plan['label'] }}</h3>
                    <p class="membership-plan__price">{{ config('membership.currency_symbol', '$') }}{{ number_format($plan['price'], 2) }} <small>{{ config('membership.currency', 'USD') }}</small></p>
                    <p class="membership-plan__duration">{{ $plan['days'] }} días de membresía</p>
                    <a class="series-button series-button--secondary" href="{{ auth()->check() ? route('account.membership') : route('register') }}">Elegir plan</a>
                </article>
            @endforeach
        </div>
        <p class="membership-notes">Los pagos son manuales: eliges un método, pagas por fuera y el equipo confirma tu solicitud antes de activar la membresía.</p>
    </section>

    <section class="membership-notes" aria-label="Cómo funciona">
        <p>Las membresías también se activan con un código de invitación. Todavía no hay pasarela de pago automática.</p>
        <p>¿Tienes un código? @auth <a href="{{ route('account.membership') }}">Canjéalo en tu cuenta</a>. @else <a href="{{ route('register') }}">Crea tu cuenta</a> y canjéalo desde allí. @endauth</p>
    </section>
</div>
@endsection
