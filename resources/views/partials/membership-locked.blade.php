@php
    $lockedTitle = $title ?? 'Contenido para miembros';
    $lockedDescription = $description ?? 'Este contenido está disponible para miembros.';
@endphp
<div class="membership-locked">
    <h2>{{ $lockedTitle }}</h2>
    <p>{{ $lockedDescription }}</p>
    <div class="membership-locked__actions">
        <a class="series-button series-button--primary" href="{{ route('membership.index') }}">Ver membresía</a>
        @guest
            <a class="series-button series-button--secondary" href="{{ route('register') }}">Crear cuenta</a>
            <a class="series-button series-button--secondary" href="{{ route('login') }}">Acceder</a>
        @else
            <a class="series-button series-button--secondary" href="{{ route('account.membership') }}">Activar membresía</a>
        @endguest
    </div>
</div>
