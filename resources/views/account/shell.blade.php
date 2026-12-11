@extends('layouts.app')
@section('content')
<div class="site-shell account-layout">
    <aside class="account-sidebar"><p class="account-greeting">Hola, {{ auth()->user()->name }}</p><nav aria-label="Mi cuenta">
        @foreach(['account.list' => ['Mi lista', 'bookmark'], 'account.recommendations' => ['Para ti', 'sparkles'], 'account.membership' => ['Membresía', 'star'], 'account.comments' => ['Mis comentarios', 'chat-bubble-left'], 'account.requests' => ['Mis pedidos', 'inbox']] as $name => [$label, $icon])
            <a href="{{ route($name) }}" @if(request()->routeIs($name) || ($name === 'account.requests' && request()->routeIs('account.requests.*'))) aria-current="page" @endif><x-dynamic-component :component="'heroicon-o-'.$icon" class="size-5" />{{ $label }}</a>
        @endforeach
    </nav><form action="{{ route('logout') }}" method="POST">@csrf<button class="account-logout" type="submit">Cerrar sesión <x-heroicon-o-arrow-right-on-rectangle class="size-4" /></button></form></aside>
    <section class="account-content" aria-labelledby="account-title">@include('account.feedback')@yield('account-content')</section>
</div>
@endsection
