<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\LauncherDevice;
use App\Models\LauncherDeviceCode;
use App\Models\LauncherInstallation;
use App\Services\DownloadQuotaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;

class DeviceAuthController extends Controller
{
    private const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function storeCode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'device_name' => ['required', 'string', 'max:120'],
            'platform' => ['nullable', 'string', 'max:40'],
            'app_version' => ['nullable', 'string', 'max:32'],
        ]);

        $deviceCode = Str::random(64);
        $userCode = $this->generateUniqueUserCode();

        $record = LauncherDeviceCode::create([
            'device_code' => $deviceCode,
            'user_code' => $userCode,
            'device_name' => trim($validated['device_name']),
            'platform' => trim((string) ($validated['platform'] ?? 'windows')) ?: 'windows',
            'app_version' => trim((string) ($validated['app_version'] ?? '')) ?: null,
            'ip_address' => $request->ip(),
            'status' => 'pending',
            'expires_at' => now()->addMinutes(10),
        ]);

        $formatted = $record->formattedUserCode();

        return response()->json([
            'device_code' => $record->device_code,
            'user_code' => $formatted,
            'verification_url' => route('device.link', ['code' => $formatted]),
            'expires_in' => 600,
            'interval' => 3,
        ], 201);
    }

    public function poll(Request $request, DownloadQuotaService $quotaService): JsonResponse
    {
        $validated = $request->validate([
            'device_code' => ['required', 'string', 'max:80'],
        ]);

        $record = LauncherDeviceCode::query()
            ->where('device_code', $validated['device_code'])
            ->first();

        if (! $record) {
            return response()->json(['status' => 'expired', 'message' => 'Código no encontrado.'], 410);
        }

        if ($record->status === 'pending' && $record->isExpired()) {
            $record->forceFill(['status' => 'expired'])->save();
        }

        if ($record->status === 'expired' || $record->status === 'consumed') {
            return response()->json(['status' => 'expired', 'message' => 'El código ha expirado. Genera uno nuevo.'], 410);
        }

        if ($record->status === 'declined') {
            return response()->json(['status' => 'declined', 'message' => 'La vinculación fue rechazada desde el navegador.'], 403);
        }

        if ($record->status !== 'approved' || ! $record->user || empty($record->plain_token_encrypted)) {
            return response()->json(['status' => 'pending'], 202);
        }

        $plainToken = Crypt::decryptString($record->plain_token_encrypted);
        $user = $record->user;
        $device = $record->launcherDevice;

        $record->forceFill([
            'status' => 'consumed',
            'plain_token_encrypted' => null,
        ])->save();

        return response()->json([
            'status' => 'approved',
            'token' => $plainToken,
            'user' => AuthController::formatUserPayload($user, $request, $quotaService),
            'device' => $device ? $this->formatDevice($device, null) : null,
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $currentToken = $user?->currentAccessToken();
        $currentTokenId = $currentToken instanceof PersonalAccessToken ? (int) $currentToken->id : null;

        $active = LauncherDevice::query()
            ->where('user_id', $user->id)
            ->active()
            ->latest('last_used_at')
            ->latest('id')
            ->get();

        return response()->json([
            'slots_used' => $active->count(),
            'slots_limit' => LauncherDevice::maxSlotsFor($user),
            'devices' => $active->map(fn (LauncherDevice $d): array => $this->formatDevice($d, $currentTokenId))->values(),
        ]);
    }

    public function destroy(Request $request, LauncherDevice $device): JsonResponse
    {
        abort_unless((int) $device->user_id === (int) $request->user()->id, 403);

        $device->revoke();

        return response()->json(['ok' => true]);
    }

    public function heartbeat(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'install_id' => ['required', 'string', 'max:64'],
            'app_version' => ['nullable', 'string', 'max:32'],
            'platform' => ['nullable', 'string', 'max:40'],
            'device_name' => ['nullable', 'string', 'max:120'],
        ]);

        $installId = trim($validated['install_id']);
        $userId = $request->user('sanctum')?->id;
        $appVersion = trim((string) ($validated['app_version'] ?? '')) ?: null;
        $cacheKey = 'launcher_hb:'.md5($installId.'|'.($userId ?? 'guest').'|'.($appVersion ?? ''));

        if (Cache::has($cacheKey)) {
            return response()->json(['ok' => true, 'cached' => true]);
        }

        $now = now();
        $existing = LauncherInstallation::query()->where('install_id', $installId)->first();

        if ($existing) {
            $existing->forceFill([
                'user_id' => $userId ?? $existing->user_id,
                'app_version' => $appVersion ?? $existing->app_version,
                'platform' => trim((string) ($validated['platform'] ?? $existing->platform)) ?: 'windows',
                'device_name' => trim((string) ($validated['device_name'] ?? $existing->device_name)) ?: $existing->device_name,
                'ip_address' => $request->ip(),
                'last_seen_at' => $now,
            ])->save();
        } else {
            LauncherInstallation::create([
                'install_id' => $installId,
                'user_id' => $userId,
                'app_version' => $appVersion,
                'platform' => trim((string) ($validated['platform'] ?? 'windows')) ?: 'windows',
                'device_name' => trim((string) ($validated['device_name'] ?? '')) ?: null,
                'ip_address' => $request->ip(),
                'first_seen_at' => $now,
                'last_seen_at' => $now,
            ]);
        }

        Cache::put($cacheKey, 1, now()->addMinutes(4));

        return response()->json(['ok' => true]);
    }

    private function generateUniqueUserCode(): string
    {
        $len = strlen(self::CODE_ALPHABET);

        do {
            $code = '';
            for ($i = 0; $i < 8; $i++) {
                $code .= self::CODE_ALPHABET[random_int(0, $len - 1)];
            }
        } while (LauncherDeviceCode::query()->where('user_code', $code)->exists());

        return $code;
    }

    /**
     * @return array<string, mixed>
     */
    private function formatDevice(LauncherDevice $device, ?int $currentTokenId): array
    {
        return [
            'id' => $device->id,
            'device_name' => $device->device_name,
            'platform' => $device->platform,
            'app_version' => $device->app_version,
            'last_used_at' => $device->last_used_at?->toIso8601String(),
            'is_current' => $currentTokenId !== null && (int) $device->token_id === (int) $currentTokenId,
        ];
    }
}
