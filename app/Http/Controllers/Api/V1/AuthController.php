<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\LauncherDevice;
use App\Models\User;
use App\Services\DownloadQuotaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    public function login(Request $request, DownloadQuotaService $quotaService): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:80'],
        ]);

        /** @var User|null $user */
        $user = User::query()->where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return response()->json([
                'message' => 'Las credenciales no son correctas.',
            ], 422);
        }

        $token = $user->createToken($credentials['device_name'] ?? 'pelismaraton-launcher')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => self::formatUserPayload($user, $request, $quotaService),
        ]);
    }

    public function me(Request $request, DownloadQuotaService $quotaService): JsonResponse
    {
        $user = $request->user();
        $token = $user?->currentAccessToken();
        $tokenId = $token instanceof PersonalAccessToken ? (int) $token->id : null;

        if ($tokenId !== null) {
            LauncherDevice::query()
                ->where('token_id', $tokenId)
                ->active()
                ->update(['last_used_at' => now()]);
        }

        return response()->json([
            'user' => self::formatUserPayload($user, $request, $quotaService),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()?->currentAccessToken();
        $tokenId = $token instanceof PersonalAccessToken ? (int) $token->id : null;
        if ($tokenId !== null) {
            LauncherDevice::query()
                ->where('token_id', $tokenId)
                ->active()
                ->update(['token_id' => null, 'revoked_at' => now()]);
        }

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return response()->json(['ok' => true]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function formatUserPayload(User $user, Request $request, DownloadQuotaService $quotaService): array
    {
        $slotsUsed = LauncherDevice::query()->where('user_id', $user->id)->active()->count();

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'avatar_url' => $user->avatar_url,
            'is_admin' => (bool) $user->is_admin,
            'membership' => $user->membershipBadge(),
            'membership_expires_at' => $user->membership_expires_at?->toIso8601String(),
            'quota' => $quotaService->status($request, $user),
            'device_slots' => [
                'used' => $slotsUsed,
                'limit' => LauncherDevice::maxSlotsFor($user),
            ],
        ];
    }
}
