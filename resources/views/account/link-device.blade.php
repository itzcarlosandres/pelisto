@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-xl px-4 py-12">
    <div class="mb-6">
        <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-indigo-400">
            PelisMaratón Launcher
        </p>
        <h1 class="mt-1.5 text-3xl font-extrabold tracking-tight text-white">
            Conectar un dispositivo
        </h1>
        <p class="mt-2 text-sm text-[#a3aebf]">
            Introduce o confirma el código que aparece en tu PelisMaratón Launcher para iniciar sesión sin escribir tu contraseña en la app.
        </p>
    </div>

    <div class="mb-6 flex items-center gap-3 rounded-2xl border border-white/10 bg-[#111620] px-4 py-3">
        @if($user->avatar_url)
            <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="h-9 w-9 rounded-full object-cover ring-1 ring-white/15">
        @else
            <div class="flex h-9 w-9 items-center justify-center rounded-full bg-indigo-500/20 text-xs font-bold text-indigo-300 ring-1 ring-indigo-400/30">
                {{ strtoupper(substr($user->name, 0, 1)) }}
            </div>
        @endif
        <div class="min-w-0 flex-1">
            <p class="text-xs text-[#a3aebf]">Conectado como</p>
            <p class="truncate text-sm font-bold text-white">{{ $user->name }} <span class="font-normal text-[#a3aebf]">({{ $user->email }})</span></p>
        </div>
        <a href="{{ route('account.devices') }}" class="text-xs font-semibold text-indigo-400 hover:text-indigo-300">
            Mis dispositivos
        </a>
    </div>

    @if(session('status_error'))
        <div class="mb-5 rounded-xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-sm text-rose-200">
            {{ session('status_error') }}
        </div>
    @endif

    @if($codeError)
        <div class="mb-5 rounded-xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-sm text-rose-200">
            {{ $codeError }}
        </div>
    @endif

    @if($pendingCode)
        <div class="rounded-2xl border border-white/10 bg-[#111620] p-6 shadow-2xl">
            <h2 class="text-base font-bold text-white">Un dispositivo solicita conectarse</h2>

            <div class="mt-4 flex items-center gap-3.5 rounded-xl border border-white/10 bg-[#080b11] p-4">
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-indigo-500/15 text-indigo-300 ring-1 ring-indigo-400/25">
                    <x-heroicon-o-computer-desktop class="size-6" />
                </div>
                <div class="min-w-0">
                    <p class="truncate text-base font-bold text-white">{{ $pendingCode->device_name }}</p>
                    <p class="text-xs text-[#a3aebf]">
                        {{ ucfirst($pendingCode->platform) }}
                        @if($pendingCode->app_version) · Versión {{ $pendingCode->app_version }} @endif
                    </p>
                </div>
            </div>

            <dl class="mt-4 space-y-2.5 text-sm">
                <div class="flex items-center justify-between">
                    <dt class="text-[#a3aebf]">Código de vinculación</dt>
                    <dd class="font-mono text-base font-extrabold tracking-[0.2em] text-white">{{ $pendingCode->formattedUserCode() }}</dd>
                </div>
                @if($pendingCode->ip_address)
                    <div class="flex items-center justify-between">
                        <dt class="text-[#a3aebf]">Solicitado desde IP</dt>
                        <dd class="font-medium text-slate-200">{{ $pendingCode->ip_address }}</dd>
                    </div>
                @endif
            </dl>

            <div class="mt-4 rounded-xl border border-amber-400/25 bg-amber-500/10 px-4 py-3 text-xs leading-relaxed text-amber-200">
                Aprueba esta solicitud solo si tú la iniciaste desde tu PC. Al aprobarla, ese dispositivo tendrá acceso a tu cuenta hasta que cierres su sesión.
            </div>

            <form method="POST" action="{{ route('device.link.approve') }}" class="mt-5 space-y-4">
                @csrf
                <input type="hidden" name="code" value="{{ $pendingCode->formattedUserCode() }}">

                @if($slotsUsed >= $slotsLimit && $activeDevices->isNotEmpty())
                    <div class="rounded-xl border border-rose-400/30 bg-rose-500/10 p-4">
                        <p class="text-xs font-bold text-rose-200">
                            Límite de dispositivos alcanzado ({{ $slotsUsed }} de {{ $slotsLimit }} en uso)
                        </p>
                        <p class="mt-1 text-xs text-rose-200/80">
                            Elige un dispositivo antiguo para desconectarlo automáticamente al aprobar este PC:
                        </p>
                        <select name="replace_device_id" required class="mt-2.5 w-full rounded-xl border border-white/15 bg-[#080b11] px-3 py-2 text-xs text-white">
                            @foreach($activeDevices as $dev)
                                <option value="{{ $dev->id }}">
                                    {{ $dev->device_name }} ({{ ucfirst($dev->platform) }} · {{ $dev->last_used_at?->diffForHumans() ?? 'activo' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="grid grid-cols-2 gap-3">
                    <button
                        type="submit"
                        formaction="{{ route('device.link.decline') }}"
                        class="rounded-xl border border-white/15 bg-white/[0.04] py-2.5 text-sm font-semibold text-slate-200 transition hover:bg-white/[0.08]"
                    >
                        Rechazar
                    </button>
                    <button
                        type="submit"
                        class="rounded-xl bg-indigo-500 py-2.5 text-sm font-bold text-white shadow-lg shadow-indigo-500/25 transition hover:bg-indigo-400"
                    >
                        Aprobar dispositivo
                    </button>
                </div>
            </form>
        </div>
    @else
        <form method="GET" action="{{ route('device.link') }}" class="rounded-2xl border border-white/10 bg-[#111620] p-6">
            <label for="device-code-input" class="block text-xs font-semibold uppercase tracking-wider text-[#a3aebf]">
                Código de 8 caracteres
            </label>
            <input
                id="device-code-input"
                type="text"
                name="code"
                value="{{ $inputCode }}"
                placeholder="5NX7-CPZD"
                maxlength="12"
                required
                autofocus
                class="mt-2 w-full rounded-xl border border-white/15 bg-[#080b11] px-4 py-3 text-center font-mono text-xl font-bold uppercase tracking-[0.25em] text-white placeholder-[#475569] focus:border-indigo-400 focus:outline-none"
            >
            <button
                type="submit"
                class="mt-4 w-full rounded-xl bg-indigo-500 py-2.5 text-sm font-bold text-white transition hover:bg-indigo-400"
            >
                Continuar
            </button>
        </form>
    @endif

    <div class="mt-5 rounded-2xl border border-white/10 bg-[#111620] px-4 py-3.5">
        <div class="flex items-center justify-between text-xs">
            <span class="text-[#a3aebf]">{{ $slotsUsed }} de {{ $slotsLimit }} dispositivos en uso</span>
            <a href="{{ route('account.devices') }}" class="font-semibold text-indigo-400 hover:text-indigo-300">
                Gestionar dispositivos
            </a>
        </div>
        <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-white/10">
            <div
                class="h-full rounded-full bg-indigo-500"
                style="width: {{ $slotsLimit > 0 ? min(100, (int) round(($slotsUsed / $slotsLimit) * 100)) : 0 }}%"
            ></div>
        </div>
    </div>
</div>
@endsection
