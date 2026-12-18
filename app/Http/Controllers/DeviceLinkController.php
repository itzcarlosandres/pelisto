<?php

namespace App\Http\Controllers;

use App\Models\LauncherDevice;
use App\Models\LauncherDeviceCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DeviceLinkController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $rawInput = (string) $request->query('code', '');
        $normalized = LauncherDeviceCode::normalizeUserCode($rawInput);

        $pendingCode = null;
        $codeError = null;

        if ($normalized !== '') {
            $pendingCode = LauncherDeviceCode::query()
                ->where('user_code', $normalized)
                ->first();

            if (! $pendingCode) {
                $codeError = 'No encontramos ningún dispositivo con ese código. Revisa que esté bien escrito.';
            } elseif ($pendingCode->status === 'pending' && $pendingCode->isExpired()) {
                $pendingCode->forceFill(['status' => 'expired'])->save();
                $codeError = 'Este código ya caducó. Genera uno nuevo en el launcher.';
                $pendingCode = null;
            } elseif ($pendingCode->status !== 'pending') {
                $codeError = 'Este código ya fue utilizado o cancelado. Genera uno nuevo en el launcher.';
                $pendingCode = null;
            }
        }

        $activeDevices = LauncherDevice::query()
            ->where('user_id', $user->id)
            ->active()
            ->latest('last_used_at')
            ->latest('id')
            ->get();

        return view('account.link-device', [
            'user' => $user,
            'inputCode' => $rawInput,
            'pendingCode' => $pendingCode,
            'codeError' => $codeError,
            'activeDevices' => $activeDevices,
            'slotsUsed' => $activeDevices->count(),
            'slotsLimit' => LauncherDevice::maxSlotsFor($user),
        ]);
    }

    public function approve(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:32'],
            'replace_device_id' => ['nullable', 'integer'],
        ]);

        $user = $request->user();
        $normalized = LauncherDeviceCode::normalizeUserCode($validated['code']);

        $record = LauncherDeviceCode::query()
            ->where('user_code', $normalized)
            ->first();

        if (! $record || $record->status !== 'pending' || $record->isExpired()) {
            if ($record && $record->status === 'pending' && $record->isExpired()) {
                $record->forceFill(['status' => 'expired'])->save();
            }

            return redirect()
                ->route('device.link')
                ->with('status_error', 'El código caducó o ya no es válido. Genera uno nuevo en el launcher.');
        }

        $maxSlots = LauncherDevice::maxSlotsFor($user);
        $activeCount = LauncherDevice::query()->where('user_id', $user->id)->active()->count();

        if ($activeCount >= $maxSlots) {
            $replaceId = isset($validated['replace_device_id']) ? (int) $validated['replace_device_id'] : 0;
            $toReplace = $replaceId > 0
                ? LauncherDevice::query()->where('user_id', $user->id)->active()->find($replaceId)
                : null;

            if (! $toReplace) {
                return redirect()
                    ->route('device.link', ['code' => $record->formattedUserCode()])
                    ->with('status_error', 'Alcanzaste el límite de dispositivos. Selecciona un dispositivo para reemplazar o cierra sesión en uno.');
            }

            $toReplace->revoke();
        }

        DB::transaction(function () use ($user, $record): void {
            $newToken = $user->createToken('launcher:'.$record->device_name);

            $device = LauncherDevice::create([
                'user_id' => $user->id,
                'token_id' => $newToken->accessToken->id,
                'device_name' => $record->device_name,
                'platform' => $record->platform,
                'app_version' => $record->app_version,
                'ip_address' => $record->ip_address,
                'last_used_at' => now(),
            ]);

            $record->forceFill([
                'user_id' => $user->id,
                'status' => 'approved',
                'plain_token_encrypted' => Crypt::encryptString($newToken->plainTextToken),
                'launcher_device_id' => $device->id,
                'approved_at' => now(),
            ])->save();
        });

        return redirect()
            ->route('account.devices')
            ->with('status', "¡Listo! {$record->device_name} ya quedó vinculado a tu cuenta. Puedes volver al launcher.");
    }

    public function decline(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:32'],
        ]);

        $normalized = LauncherDeviceCode::normalizeUserCode($validated['code']);
        $record = LauncherDeviceCode::query()
            ->where('user_code', $normalized)
            ->where('status', 'pending')
            ->first();

        if ($record) {
            $record->forceFill([
                'user_id' => $request->user()->id,
                'status' => 'declined',
            ])->save();
        }

        return redirect()
            ->route('account.devices')
            ->with('status', 'Solicitud de vinculación rechazada.');
    }

    public function devices(Request $request): View
    {
        $user = $request->user();

        $activeDevices = LauncherDevice::query()
            ->where('user_id', $user->id)
            ->active()
            ->latest('last_used_at')
            ->latest('id')
            ->get();

        $removedDevices = LauncherDevice::query()
            ->where('user_id', $user->id)
            ->whereNotNull('revoked_at')
            ->latest('revoked_at')
            ->limit(5)
            ->get();

        return view('account.devices', [
            'activeDevices' => $activeDevices,
            'removedDevices' => $removedDevices,
            'slotsUsed' => $activeDevices->count(),
            'slotsLimit' => LauncherDevice::maxSlotsFor($user),
        ]);
    }

    public function revokeDevice(Request $request, LauncherDevice $device): RedirectResponse
    {
        abort_unless((int) $device->user_id === (int) $request->user()->id, 403);

        $name = $device->device_name;
        $device->revoke();

        return redirect()
            ->route('account.devices')
            ->with('status', "Se cerró la sesión de {$name}.");
    }
}
