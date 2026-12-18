@extends('account.shell')
@section('account-content')
<div class="account-heading">
    <div>
        <h1 id="account-title">Tus dispositivos</h1>
        <p>Instalaciones del PelisMaratón Launcher conectadas a tu cuenta. Desvincula las que ya no uses.</p>
    </div>
    <a class="series-button series-button--primary" href="{{ route('device.link') }}">
        <x-heroicon-o-plus class="size-4" />
        Conectar un dispositivo
    </a>
</div>

<div class="account-devices-meter">
    <div class="account-devices-meter__head">
        <strong>{{ $slotsUsed }} de {{ $slotsLimit }} dispositivos en uso</strong>
        @if(! auth()->user()->isMember())
            <a href="{{ route('membership.index') }}">¿Necesitas más? Hasta 5 con Membresía</a>
        @endif
    </div>
    <div class="account-devices-meter__track">
        <div
            class="account-devices-meter__fill"
            style="width: {{ $slotsLimit > 0 ? min(100, (int) round(($slotsUsed / $slotsLimit) * 100)) : 0 }}%"
        ></div>
    </div>
</div>

@if($activeDevices->isEmpty() && $removedDevices->isEmpty())
    <div class="account-empty">
        <x-heroicon-o-computer-desktop class="size-8" />
        <h2>No tienes dispositivos vinculados</h2>
        <p>Abre el PelisMaratón Launcher en tu PC y elige «Conectar con PelisMaratón» para vincularlo sin contraseña.</p>
        <a class="series-button series-button--secondary" href="{{ route('device.link') }}">Vincular con código</a>
    </div>
@else
    <div class="account-devices-list">
        @foreach($activeDevices as $device)
            <article class="account-device-row">
                <div class="account-device-row__lead">
                    <div class="account-device-row__icon">
                        <x-heroicon-o-computer-desktop class="size-5" />
                    </div>
                    <div class="account-device-row__info">
                        <div class="account-device-row__title">
                            <strong>{{ $device->device_name }}</strong>
                            <span class="account-device-row__badge account-device-row__badge--active">Activo</span>
                        </div>
                        <p class="account-device-row__meta">
                            {{ ucfirst($device->platform) }}
                            @if($device->app_version) · Versión {{ $device->app_version }} @endif
                            · Último uso {{ $device->last_used_at?->diffForHumans() ?? $device->created_at->diffForHumans() }}
                        </p>
                    </div>
                </div>

                <form method="POST" action="{{ route('account.devices.destroy', $device) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="account-device-row__revoke">
                        Cerrar sesión
                    </button>
                </form>
            </article>
        @endforeach

        @foreach($removedDevices as $device)
            <article class="account-device-row account-device-row--removed">
                <div class="account-device-row__lead">
                    <div class="account-device-row__icon">
                        <x-heroicon-o-computer-desktop class="size-5" />
                    </div>
                    <div class="account-device-row__info">
                        <div class="account-device-row__title">
                            <strong>{{ $device->device_name }}</strong>
                            <span class="account-device-row__badge">Desvinculado</span>
                        </div>
                        <p class="account-device-row__meta">
                            {{ ucfirst($device->platform) }}
                            @if($device->app_version) · Versión {{ $device->app_version }} @endif
                            · Cerrado {{ $device->revoked_at?->diffForHumans() }}
                        </p>
                    </div>
                </div>
            </article>
        @endforeach
    </div>
@endif
@endsection
