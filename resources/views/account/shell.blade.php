@extends('layouts.app')
@section('content')
@php
    $accountUser = auth()->user();
    $accountIsMember = $accountUser->isMember();
    $accountBadge = $accountUser->membershipBadge();
    $accountInitial = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($accountUser->name, 0, 1));
@endphp
<div class="site-shell account-layout">
    <aside class="account-sidebar">
        <div @class(['account-profile-card', 'account-profile-card--member' => $accountIsMember])>
            <div class="account-profile-card__avatar" aria-hidden="true">
                <span>{{ $accountInitial }}</span>
                @if($accountIsMember)
                    <span class="account-profile-card__crown" title="Miembro {{ $accountBadge['label'] }}">
                        <x-heroicon-s-star class="size-2.5" />
                    </span>
                @endif
            </div>
            <div class="account-profile-card__info">
                <p class="account-profile-card__name">{{ $accountUser->name }}</p>
                @if($accountIsMember)
                    <span class="membership-badge membership-badge--{{ $accountBadge['color'] }}">
                        <x-heroicon-s-star class="size-2.5" />
                        {{ $accountBadge['label'] }}
                    </span>
                    <small class="account-profile-card__meta">
                        @if($accountUser->membership_expires_at)
                            Hasta {{ $accountUser->membership_expires_at->format('d/m/Y') }}
                        @else
                            Miembro activo
                        @endif
                    </small>
                @else
                    <a href="{{ route('membership.index') }}" class="account-profile-card__upgrade">
                        Plan gratuito · Mejorar
                    </a>
                @endif
            </div>
        </div>
        <nav aria-label="Mi cuenta">
        @foreach(['account.list' => ['Mi lista', 'bookmark'], 'account.recommendations' => ['Para ti', 'sparkles'], 'account.membership' => ['Membresía', 'star'], 'account.comments' => ['Mis comentarios', 'chat-bubble-left'], 'account.requests' => ['Mis pedidos', 'inbox']] as $name => [$label, $icon])
            <a href="{{ route($name) }}" @if(request()->routeIs($name) || ($name === 'account.requests' && request()->routeIs('account.requests.*'))) aria-current="page" @endif><x-dynamic-component :component="'heroicon-o-'.$icon" class="size-5" />{{ $label }}</a>
        @endforeach
    </nav><form action="{{ route('logout') }}" method="POST">@csrf<button class="account-logout" type="submit">Cerrar sesión <x-heroicon-o-arrow-right-on-rectangle class="size-4" /></button></form></aside>
    <section class="account-content" aria-labelledby="account-title">@include('account.feedback')@yield('account-content')</section>
</div>
@endsection
