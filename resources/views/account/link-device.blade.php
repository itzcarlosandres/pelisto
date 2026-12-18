@extends('layouts.app')

@section('content')
<div class="device-link-shell">
    <div class="account-auth__intro">
        <span class="account-eyebrow">PELISMARATÓN LAUNCHER</span>
        <h1>Conectar un dispositivo</h1>
        <p>Introduce o confirma el código que aparece en tu PelisMaratón Launcher para iniciar sesión sin escribir tu contraseña.</p>
    </div>

    <div class="device-link-user">
        <div class="device-link-user__lead">
            <div class="device-link-user__avatar">
                @if($user->avatar_url)
                    <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}">
                @else
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                @endif
            </div>
            <div class="device-link-user__meta">
                <small>Conectado como</small>
                <strong>{{ $user->name }} ({{ $user->email }})</strong>
            </div>
        </div>
        <a href="{{ route('account.devices') }}" class="device-link-user__link">Mis dispositivos</a>
    </div>

    @if(session('status_error'))
        <div class="account-notice account-notice--error">{{ session('status_error') }}</div>
    @endif

    @if($codeError)
        <div class="account-notice account-notice--error">{{ $codeError }}</div>
    @endif

    @if($pendingCode)
        <div class="device-link-card">
            <h2>Un dispositivo solicita conectarse</h2>

            <div class="device-link-target">
                <div class="account-device-row__icon">
                    <x-heroicon-o-computer-desktop class="size-5" />
                </div>
                <div class="account-device-row__info">
                    <div class="account-device-row__title">
                        <strong>{{ $pendingCode->device_name }}</strong>
                    </div>
                    <p class="account-device-row__meta">
                        {{ ucfirst($pendingCode->platform) }}
                        @if($pendingCode->app_version) · Versión {{ $pendingCode->app_version }} @endif
                    </p>
                </div>
            </div>

            <dl class="device-link-facts">
                <div class="device-link-facts__row">
                    <dt>Código de vinculación</dt>
                    <dd class="device-link-code">{{ $pendingCode->formattedUserCode() }}</dd>
                </div>
                @if($pendingCode->ip_address)
                    <div class="device-link-facts__row">
                        <dt>Solicitado desde IP</dt>
                        <dd>{{ $pendingCode->ip_address }}</dd>
                    </div>
                @endif
            </dl>

            <div class="device-link-warn">
                Aprueba esta solicitud solo si tú la iniciaste desde tu PC. Ese dispositivo tendrá acceso a tu cuenta hasta que cierres su sesión.
            </div>

            <form method="POST" action="{{ route('device.link.approve') }}" class="account-form">
                @csrf
                <input type="hidden" name="code" value="{{ $pendingCode->formattedUserCode() }}">

                @if($slotsUsed >= $slotsLimit && $activeDevices->isNotEmpty())
                    <div class="account-notice account-notice--error" style="margin-top: 16px; margin-bottom: 0;">
                        <strong>Límite de dispositivos alcanzado ({{ $slotsUsed }} de {{ $slotsLimit }} en uso)</strong>
                        <p class="account-hint" style="margin-top: 4px; color: #ffd1d1;">Elige un dispositivo antiguo para desconectarlo al aprobar este PC:</p>
                        <select name="replace_device_id" required style="margin-top: 10px;">
                            @foreach($activeDevices as $dev)
                                <option value="{{ $dev->id }}">
                                    {{ $dev->device_name }} ({{ ucfirst($dev->platform) }} · {{ $dev->last_used_at?->diffForHumans() ?? 'activo' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="device-link-actions">
                    <button type="submit" formaction="{{ route('device.link.decline') }}" class="series-button series-button--secondary">
                        Rechazar
                    </button>
                    <button type="submit" class="series-button series-button--primary">
                        Aprobar dispositivo
                    </button>
                </div>
            </form>
        </div>
    @else
        <form method="GET" action="{{ route('device.link') }}" class="device-link-card account-form">
            <label for="device-code-input">Código de 8 caracteres</label>
            <input
                id="device-code-input"
                type="text"
                name="code"
                value="{{ $inputCode }}"
                placeholder="5NX7-CPZD"
                maxlength="12"
                required
                autofocus
                class="device-link-code-input"
            >
            <button type="submit" class="series-button series-button--primary" style="justify-content: center; width: 100%; min-height: 48px; margin-top: 8px;">
                Continuar
            </button>
        </form>
    @endif

    <div class="account-devices-meter" style="margin-top: 20px;">
        <div class="account-devices-meter__head">
            <strong>{{ $slotsUsed }} de {{ $slotsLimit }} dispositivos en uso</strong>
            <a href="{{ route('account.devices') }}">Gestionar dispositivos</a>
        </div>
        <div class="account-devices-meter__track">
            <div
                class="account-devices-meter__fill"
                style="width: {{ $slotsLimit > 0 ? min(100, (int) round(($slotsUsed / $slotsLimit) * 100)) : 0 }}%"
            ></div>
        </div>
    </div>
</div>
@endsection
