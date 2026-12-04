<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\MobileApiToken;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class VerifyMobileBearerToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $plainToken = $request->bearerToken();

        if (! is_string($plainToken) || $plainToken === '') {
            return $this->errorResponse(401, 'UNAUTHENTICATED', 'Missing Bearer access token.');
        }

        $tokenHash = hash('sha256', $plainToken);

        $token = MobileApiToken::query()
            ->with(['user', 'device'])
            ->where('token_hash', $tokenHash)
            ->first();

        if (! $token) {
            return $this->errorResponse(401, 'UNAUTHENTICATED', 'Invalid access token.');
        }

        if ($token->revoked_at !== null) {
            return $this->errorResponse(401, 'TOKEN_REVOKED', 'Access token has been revoked.');
        }

        if ($token->expires_at === null || $token->expires_at->isPast()) {
            return $this->errorResponse(401, 'TOKEN_EXPIRED', 'Access token has expired.');
        }

        $user = $token->user;
        if (! $user || (isset($user->is_active) && ! $user->is_active)) {
            return $this->errorResponse(403, 'ACCOUNT_INACTIVE', 'User account is inactive.');
        }

        $device = $token->device;
        if ($token->attendance_device_id !== null) {
            if (! $device || $device->status !== 'ACTIVE') {
                return $this->errorResponse(403, 'DEVICE_NOT_ACTIVE', 'Bound mobile device is not active.');
            }
        }

        $headerDeviceId = $request->header('X-Device-Id');
        if (is_string($headerDeviceId) && $headerDeviceId !== '') {
            if (! $device || ! hash_equals((string) $device->device_uuid, $headerDeviceId)) {
                return $this->errorResponse(403, 'DEVICE_BINDING_MISMATCH', 'X-Device-Id does not match the bound device.');
            }
        }

        $token->forceFill(['last_used_at' => now()])->saveQuietly();

        Auth::setUser($user);
        $request->setUserResolver(static fn () => $user);
        $request->attributes->set('mobile_token', $token);
        $request->attributes->set('attendance_device', $device);

        return $next($request);
    }

    private function errorResponse(int $status, string $errorCode, string $message): JsonResponse
    {
        return response()->json([
            'success' => false,
            'error_code' => $errorCode,
            'message' => $message,
        ], $status);
    }
}
