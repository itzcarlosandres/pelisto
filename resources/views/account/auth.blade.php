@extends('layouts.app')
@section('content')
@php
    $titles = ['login' => 'Qué bueno verte de nuevo', 'register' => 'Tu próxima historia empieza aquí', 'forgot' => 'Recupera tu acceso', 'reset' => 'Una nueva contraseña'];
    $actions = ['login' => route('login'), 'register' => route('register'), 'forgot' => route('password.email'), 'reset' => route('password.update')];
    $labels = ['login' => 'Acceder', 'register' => 'Crear mi cuenta', 'forgot' => 'Enviar enlace de recuperación', 'reset' => 'Guardar contraseña'];
@endphp
<section class="auth-stage" aria-labelledby="auth-title">
    @if(! empty($posters))
        <div class="auth-stage__backdrop" aria-hidden="true">
            @foreach(array_chunk($posters, 6) as $index => $column)
                <div class="auth-stage__column auth-stage__column--{{ $index % 2 === 0 ? 'up' : 'down' }}">
                    @foreach(array_merge($column, $column) as $poster)
                        <img src="{{ $poster }}" alt="" loading="lazy" decoding="async">
                    @endforeach
                </div>
            @endforeach
        </div>
    @endif
    <div class="auth-stage__veil" aria-hidden="true"></div>

    <div class="auth-stage__panel">
        <span class="auth-stage__eyebrow"><x-heroicon-o-sparkles class="size-3.5" aria-hidden="true" /> Tu cuenta</span>
        <div class="account-auth__intro">
            <h1 id="auth-title">{{ $titles[$mode] }}</h1>
            <p>{{ in_array($mode, ['forgot', 'reset']) ? 'Te ayudamos a volver a tu cuenta de forma segura.' : 'Guarda lo que quieres ver, comparte tu opinión y pide los títulos que faltan.' }}</p>
        </div>

        @include('account.feedback')

        <form method="POST" action="{{ $actions[$mode] }}" class="account-form" x-data="{ visible: false, sending: false }" @submit="if (sending) $event.preventDefault(); else sending = true" novalidate>
            @csrf
            @if($mode === 'reset')<input type="hidden" name="token" value="{{ $token }}">@endif
            @if($mode === 'register')<label for="name">Nombre visible</label><input id="name" name="name" value="{{ old('name') }}" autocomplete="nickname" maxlength="80" required @error('name') aria-invalid="true" aria-describedby="error-name" @enderror>@include('account.error', ['field' => 'name'])<p class="account-hint">Este nombre aparecerá junto a tus comentarios.</p>@endif
            <label for="email">Correo electrónico</label><input id="email" name="email" type="email" value="{{ old('email', $email ?? '') }}" autocomplete="email" required @error('email') aria-invalid="true" aria-describedby="error-email" @enderror>@include('account.error', ['field' => 'email'])
            @if($mode !== 'forgot')
                <label for="password">Contraseña</label><div class="account-password"><input id="password" name="password" type="password" :type="visible ? 'text' : 'password'" autocomplete="{{ $mode === 'login' ? 'current-password' : 'new-password' }}" maxlength="128" required @error('password') aria-invalid="true" aria-describedby="error-password" @enderror><button type="button" @click="visible = !visible" :aria-pressed="visible" x-text="visible ? 'Ocultar' : 'Mostrar'">Mostrar</button></div>@include('account.error', ['field' => 'password'])
                @if($mode !== 'login')<p class="account-hint">Usa al menos 12 caracteres.</p><label for="password_confirmation">Confirmar contraseña</label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>@else<div class="account-form__between"><label class="account-checkbox"><input type="checkbox" name="remember" value="1"> Recordarme</label><a href="{{ route('password.request') }}">Olvidé mi contraseña</a></div>@endif
            @endif
            <button class="series-button series-button--primary" :disabled="sending" type="submit" x-text="sending ? 'Un momento…' : @js($labels[$mode])">{{ $labels[$mode] }}</button>
        </form>

        <p class="account-auth__switch">@if($mode === 'login')¿Todavía no tienes cuenta? <a href="{{ route('register') }}">Crear cuenta</a>@else<a href="{{ route('login') }}">Volver al acceso</a>@endif</p>
    </div>
</section>
@endsection
