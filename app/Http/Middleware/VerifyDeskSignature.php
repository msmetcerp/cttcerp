<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\AttendanceDevice;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

class VerifyDeskSignature
{
    public const MAX_TIMESTAMP_DRIFT_SECONDS = 60;

    public function handle(Request $request, Closure $next): Response
    {
        $deviceId = (string) $request->header('X-Device-Id', '');
        $timestampHeader = (string) $request->header('X-Device-Timestamp', '');
        $signatureHeader = (string) $request->header('X-Device-Signature', '');

        if ($deviceId === '' || $timestampHeader === '' || $signatureHeader === '') {
            return $this->errorResponse(401, 'MISSING_DEVICE_HEADERS', 'X-Device-Id, X-Device-Timestamp, and X-Device-Signature headers are required.');
        }

        $requestEpoch = $this->parseTimestamp($timestampHeader);
        if ($requestEpoch === null || abs(now()->timestamp - $requestEpoch) > self::MAX_TIMESTAMP_DRIFT_SECONDS) {
            return $this->errorResponse(401, 'INVALID_DEVICE_TIMESTAMP', 'X-Device-Timestamp is missing, malformed, or outside the 60-second drift window.');
        }

        $device = AttendanceDevice::query()
            ->where('device_uuid', $deviceId)
            ->first();

        if (! $device) {
            return $this->errorResponse(401, 'UNKNOWN_DEVICE', 'Registered desk device was not found.');
        }

        if (! in_array($device->device_type, ['WARDEN_DESK_PC', 'WARDEN_TABLET'], true)) {
            return $this->errorResponse(403, 'INVALID_DEVICE_TYPE', 'Device is not authorized as a warden desk terminal.');
        }

        if ($device->status !== 'ACTIVE') {
            return $this->errorResponse(403, 'DEVICE_REVOKED', 'Desk terminal is not in ACTIVE status.');
        }

        $publicKeyRaw = self::extractEd25519PublicKey((string) $device->public_key_pem);
        if ($publicKeyRaw === null) {
            return $this->errorResponse(401, 'DEVICE_KEY_MISSING', 'Desk terminal Ed25519 public key is missing or invalid.');
        }

        $signatureRaw = self::decodeBinary($signatureHeader);
        if ($signatureRaw === null || strlen($signatureRaw) !== SODIUM_CRYPTO_SIGN_BYTES) {
            return $this->errorResponse(401, 'INVALID_DEVICE_SIG', 'Malformed Ed25519 signature.');
        }

        $canonicalPayload = self::buildCanonicalPayload($request, $timestampHeader);

        if (! sodium_crypto_sign_verify_detached($signatureRaw, $canonicalPayload, $publicKeyRaw)) {
            return $this->errorResponse(401, 'INVALID_DEVICE_SIG', 'Desk Ed25519 signature verification failed.');
        }

        $request->attributes->set('desk_device', $device);
        $request->attributes->set('attendance_device', $device);

        return $next($request);
    }

    public static function buildCanonicalPayload(Request $request, string $timestamp): string
    {
        $method = strtoupper($request->method());
        $path = '/' . ltrim($request->path(), '/');
        $bodyHash = hash('sha256', (string) $request->getContent());

        return "{$method}\n{$path}\n{$timestamp}\n{$bodyHash}";
    }

    public static function extractEd25519PublicKey(string $pemOrEncoded): ?string
    {
        $trimmed = trim($pemOrEncoded);
        if ($trimmed === '') {
            return null;
        }

        if (str_contains($trimmed, 'BEGIN PUBLIC KEY')) {
            $lines = preg_split('/\R/', $trimmed) ?: [];
            $b64 = '';
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '-----')) {
                    continue;
                }
                $b64 .= $line;
            }
            $der = base64_decode($b64, true);
            if ($der === false) {
                return null;
            }
            if (strlen($der) === SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
                return $der;
            }
            // RFC 8410 Ed25519 SubjectPublicKeyInfo DER is 12-byte header + 32-byte raw key (44 bytes total)
            if (strlen($der) === 44) {
                return substr($der, -SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES);
            }

            return null;
        }

        $decoded = self::decodeBinary($trimmed);
        if ($decoded !== null && strlen($decoded) === SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
            return $decoded;
        }

        return null;
    }

    public static function decodeBinary(string $encoded): ?string
    {
        $trimmed = trim($encoded);
        if ($trimmed === '') {
            return null;
        }

        if (ctype_xdigit($trimmed) && (strlen($trimmed) % 2) === 0) {
            $bin = hex2bin($trimmed);

            return $bin === false ? null : $bin;
        }

        $bin = base64_decode($trimmed, true);

        return $bin === false ? null : $bin;
    }

    private function parseTimestamp(string $value): ?int
    {
        if (ctype_digit($value)) {
            return (int) $value;
        }

        try {
            return Carbon::parse($value)->timestamp;
        } catch (\Throwable) {
            return null;
        }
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
