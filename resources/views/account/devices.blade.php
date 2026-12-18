@extends('account.shell', [
    'title' => 'Tus dispositivos',
    'subtitle' => 'Instalaciones del PelisMaratón Launcher conectadas a tu cuenta. Desvincula las que ya no uses.',
])

@section('account-content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="min-w-0 flex-1 rounded-2xl border border-white/10 bg-[#111620] p-4">
            <div class="flex items-center justify-between text-xs">
                <span class="font-semibold text-slate-200">{{ $slotsUsed }} de {{ $slotsLimit }} dispositivos en uso</span>
                @if(! auth()->user()->isMember())
                    <a href="{{ route('membership.index') }}" class="font-semibold text-indigo-400 hover:text-indigo-300">
                        ¿Necesitas más? Hasta 5 con Membresía
                    </a>
                @endif
            </div>
            <div class="mt-2.5 h-2 overflow-hidden rounded-full bg-white/10">
                <div
                    class="h-full rounded-full bg-indigo-500 transition-all"
                    style="width: {{ $slotsLimit > 0 ? min(100, (int) round(($slotsUsed / $slotsLimit) * 100)) : 0 }}%"
                ></div>
            </div>
        </div>

        <a
            href="{{ route('device.link') }}"
            class="inline-flex items-center gap-2 rounded-xl bg-indigo-500 px-4 py-2.5 text-sm font-bold text-white shadow-lg shadow-indigo-500/20 transition hover:bg-indigo-400"
        >
            <x-heroicon-o-plus class="size-4" />
            Conectar un dispositivo
        </a>
    </div>

    @if($activeDevices->isEmpty() && $removedDevices->isEmpty())
        <div class="rounded-2xl border border-white/10 bg-[#111620] p-8 text-center">
            <x-heroicon-o-computer-desktop class="mx-auto size-10 text-slate-500" />
            <p class="mt-3 text-sm font-semibold text-white">No tienes dispositivos vinculados</p>
            <p class="mt-1 text-xs text-[#a3aebf]">
                Abre el PelisMaratón Launcher en tu PC y elige "Conectar con PelisMaratón" para vincularlo.
            </p>
        </div>
    @else
        <div class="divide-y divide-white/[0.06] overflow-hidden rounded-2xl border border-white/10 bg-[#111620]">
            @foreach($activeDevices as $device)
                <div class="flex flex-wrap items-center justify-between gap-4 p-4">
                    <div class="flex items-center gap-3.5">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-indigo-500/15 text-indigo-300 ring-1 ring-indigo-400/25">
                            <x-heroicon-o-computer-desktop class="size-6" />
                        </div>
                        <div>
                            <p class="text-sm font-bold text-white">{{ $device->device_name }}</p>
                            <p class="mt-0.5 text-xs text-[#a3aebf]">
                                {{ $device->platform }}
                                @if($device->app_version) · Versión {{ $device->app_version }} @endif
                                · Último uso {{ $device->last_used_at?->diffForHumans() ?? $device->created_at->diffForHumans() }}
                            </p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('account.devices.destroy', $device) }}">
                        @csrf
                        @method('DELETE')
                        <button
                            type="submit"
                            class="rounded-xl border border-rose-500/30 bg-rose-500/10 px-3.5 py-2 text-xs font-semibold text-rose-300 transition hover:bg-rose-500/20"
                        >
                            Cerrar sesión
                        </button>
                    </form>
                </div>
            @endforeach

            @foreach($removedDevices as $device)
                <div class="flex flex-wrap items-center justify-between gap-4 bg-white/[0.015] p-4 opacity-60">
                    <div class="flex items-center gap-3.5">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white/[0.06] text-slate-400">
                            <x-heroicon-o-computer-desktop class="size-6" />
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <p class="text-sm font-bold text-slate-300">{{ $device->device_name }}</p>
                                <span class="rounded-md bg-white/10 px-2 py-0.5 text-[10px] font-semibold text-slate-300">
                                    Desvinculado
                                </span>
                            </div>
                            <p class="mt-0.5 text-xs text-[#a3aebf]">
                                {{ $device->platform }}
                                @if($device->app_version) · Versión {{ $device->app_version }} @endif
                                · Cerrado {{ $device->revoked_at?->diffForHumans() }}
                            </p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
