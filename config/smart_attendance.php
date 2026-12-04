<?php

use Illuminate\Support\Str;

return [

    /*
    |--------------------------------------------------------------------------
    | Python FastAPI Biometric Microservice (100% Open-Source Self-Hosted)
    |--------------------------------------------------------------------------
    */
    'ai_service_url' => env('SMART_ATTENDANCE_AI_URL', 'http://127.0.0.1:8001'),

    'ai_hmac_secret' => env('SMART_ATTENDANCE_AI_HMAC_SECRET', 'cttc-internal-hmac-secret-dev'),

    'ai_timeout_ms' => (int) env('SMART_ATTENDANCE_AI_TIMEOUT_MS', 1500),

    'ai_enroll_timeout_ms' => (int) env('SMART_ATTENDANCE_AI_ENROLL_TIMEOUT_MS', 3000),

    /*
    |--------------------------------------------------------------------------
    | Biometric Liveness & Matching Thresholds (YuNet + SFace + MiniFASNet)
    |--------------------------------------------------------------------------
    */
    'min_liveness_score' => (float) env('SMART_ATTENDANCE_MIN_LIVENESS_SCORE', 0.85),

    'min_face_match_1to1' => (float) env('SMART_ATTENDANCE_MIN_FACE_MATCH_1TO1', 0.40),

    'min_face_match_1ton' => (float) env('SMART_ATTENDANCE_MIN_FACE_MATCH_1TON', 0.48),

    'twin_margin_min' => (float) env('SMART_ATTENDANCE_TWIN_MARGIN_MIN', 0.08),

    /*
    |--------------------------------------------------------------------------
    | Replay & Challenge Nonce Protection
    |--------------------------------------------------------------------------
    */
    'challenge_nonce_ttl_seconds' => (int) env('SMART_ATTENDANCE_NONCE_TTL', 60),

    'max_clock_skew_seconds' => (int) env('SMART_ATTENDANCE_MAX_CLOCK_SKEW_SECONDS', 120),

    /*
    |--------------------------------------------------------------------------
    | Location Integrity & Geofence Controls
    |--------------------------------------------------------------------------
    */
    'max_gps_accuracy_meters' => (float) env('SMART_ATTENDANCE_MAX_GPS_ACCURACY_M', 35),

    'max_accuracy_buffer_meters' => (float) env('SMART_ATTENDANCE_MAX_ACCURACY_BUFFER_M', 20),

    'max_gps_speed_mps' => (float) env('SMART_ATTENDANCE_MAX_GPS_SPEED_MPS', 6.0),

    'max_gps_age_ms' => (int) env('SMART_ATTENDANCE_MAX_GPS_AGE_MS', 15000),

    'max_plausible_speed_kmh' => (float) env('SMART_ATTENDANCE_MAX_PLAUSIBLE_SPEED_KMH', 120),

    'gate_qr_secret' => env('SMART_ATTENDANCE_GATE_QR_SECRET', 'cttc-gate-qr-totp-secret-dev'),

    'gate_qr_window_seconds' => (int) env('SMART_ATTENDANCE_GATE_QR_WINDOW', 30),

    /*
    |--------------------------------------------------------------------------
    | India DPDP Act 2023 Compliance & Biometric Envelope Encryption
    |--------------------------------------------------------------------------
    */
    'consent_version' => env('SMART_ATTENDANCE_CONSENT_VERSION', 'v1.2-2026'),

    'encryption_kek' => env('SMART_ATTENDANCE_KEK') ?: (function (): string {
        $appKey = (string) env('APP_KEY', 'cttc-smart-attendance-fallback-app-key');
        if (Str::startsWith($appKey, 'base64:')) {
            $decoded = base64_decode(substr($appKey, 7), true);
            $rawKey = $decoded !== false ? $decoded : $appKey;
        } else {
            $rawKey = $appKey;
        }

        return 'base64:' . base64_encode(hash_hkdf('sha256', $rawKey, 32, 'smart-attendance-kek-v1'));
    })(),

    'openbao' => [
        'enabled' => (bool) env('OPENBAO_ENABLED', false),
        'url' => env('OPENBAO_ADDR', 'http://127.0.0.1:8200'),
        'token' => env('OPENBAO_TOKEN'),
        'transit_key' => env('OPENBAO_TRANSIT_KEY', 'smart-attendance-kek'),
        'kms_key_id' => env('SMART_ATTENDANCE_KMS_KEY_ID', 'local-hkdf-kek-v1'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Hostel Curfew & Movement State Rules (IST)
    |--------------------------------------------------------------------------
    */
    'timezone' => env('SMART_ATTENDANCE_TIMEZONE', 'Asia/Kolkata'),

    'default_curfew_start' => env('SMART_ATTENDANCE_CURFEW_START', '21:00:00'),

    'default_curfew_end' => env('SMART_ATTENDANCE_CURFEW_END', '06:00:00'),

    'default_curfew_grace_minutes' => (int) env('SMART_ATTENDANCE_CURFEW_GRACE_MINUTES', 10),

    'min_reentry_cooldown_seconds' => (int) env('SMART_ATTENDANCE_REENTRY_COOLDOWN_SECONDS', 0),

    /*
    |--------------------------------------------------------------------------
    | Multi-Channel Notifications (100% Free Primary: Database + SMTP Mail)
    |--------------------------------------------------------------------------
    */
    'notifications' => [
        'database_enabled' => true,
        'mail_enabled' => (bool) env('SMART_ATTENDANCE_MAIL_NOTIFICATIONS', true),
        'quiet_hours_start' => env('SMART_ATTENDANCE_QUIET_START', '22:30:00'),
        'quiet_hours_end' => env('SMART_ATTENDANCE_QUIET_END', '06:00:00'),
        'throttle_unauthorized_seconds' => (int) env('SMART_ATTENDANCE_THROTTLE_UNAUTH_SEC', 300),
    ],

];
