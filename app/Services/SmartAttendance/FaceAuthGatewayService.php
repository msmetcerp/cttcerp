<?php

namespace App\Services\SmartAttendance;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class FaceAuthGatewayService
{
    /**
     * Validate face quality, liveness, duplicate identity, and extract 128-D SFace embedding.
     *
     * @return array<string, mixed>
     */
    public function enrollValidateAndExtract(
        int $studentId,
        string $poseType,
        string $imageBase64,
        bool $checkDuplicate = true,
    ): array {
        $payload = [
            'student_id' => $studentId,
            'pose_type' => $poseType,
            'image_b64' => $imageBase64,
            'check_duplicate' => $checkDuplicate,
        ];

        $result = $this->sendSignedRequest(
            method: 'POST',
            path: '/internal/v1/enroll/validate-and-extract',
            payload: $payload,
            timeoutMs: (int) config('smart_attendance.ai_enroll_timeout_ms', 3000),
        );

        if (! $result['ok']) {
            return $this->failureResponse($result['error_code'], $result['message'], $result['data']);
        }

        $data = $result['data'];
        $minLiveness = (float) config('smart_attendance.min_liveness_score', 0.85);
        $livenessScore = (float) ($data['liveness_score'] ?? 0.0);

        if (isset($data['liveness_passed']) && $data['liveness_passed'] !== true) {
            return $this->failureResponse('LIVENESS_FAILED', 'Enrollment frame failed liveness check.', $data);
        }

        if ($livenessScore < $minLiveness) {
            return $this->failureResponse('LIVENESS_FAILED', 'Enrollment liveness score below minimum threshold.', $data);
        }

        if (! ($data['passed'] ?? false)) {
            $errCode = ! empty($data['duplicate_candidates']) ? 'DUPLICATE_IDENTITY_DETECTED' : 'QUALITY_GATE_FAILED';

            return $this->failureResponse($errCode, 'Enrollment quality or duplicate check failed.', $data);
        }

        return [
            'success' => true,
            'error_code' => null,
            'passed' => true,
            'quality' => $data['quality'] ?? [],
            'liveness_score' => $livenessScore,
            'embedding_b64' => $data['embedding_b64'] ?? null,
            'embedding' => $data['embedding'] ?? null,
            'duplicate_candidates' => $data['duplicate_candidates'] ?? [],
            'raw' => $data,
        ];
    }

    /**
     * 1:1 mobile/kiosk verification.
     * STRICT SECURITY GATE: Liveness MUST pass independently BEFORE face match is accepted.
     *
     * @param  array<int, string>  $framesBase64
     * @return array<string, mixed>
     */
    public function verify(
        int $studentId,
        array $framesBase64,
        string $challengeType = 'PASSIVE_BURST',
        ?float $minLiveness = null,
        ?float $minSimilarity = null,
    ): array {
        $minLiveness ??= (float) config('smart_attendance.min_liveness_score', 0.85);
        $minSimilarity ??= (float) config('smart_attendance.min_face_match_1to1', 0.40);

        $result = $this->sendSignedRequest(
            method: 'POST',
            path: '/internal/v1/verify',
            payload: [
                'student_id' => $studentId,
                'challenge_type' => $challengeType,
                'frames_b64' => array_values($framesBase64),
                'min_liveness' => $minLiveness,
                'min_similarity' => $minSimilarity,
            ],
            timeoutMs: (int) config('smart_attendance.ai_timeout_ms', 1500),
        );

        if (! $result['ok']) {
            return $this->failureResponse($result['error_code'], $result['message'], $result['data']);
        }

        $data = $result['data'];
        $livenessPassedFlag = ($data['liveness_passed'] ?? false) === true;
        $livenessScore = (float) ($data['liveness_score'] ?? 0.0);
        $attackType = (string) ($data['attack_type'] ?? 'NONE');
        $similarity = (float) ($data['similarity'] ?? 0.0);
        $inferenceMs = (int) ($data['inference_ms'] ?? 0);

        // GATE 1 (Separate Liveness Layer): Reject immediately even if face similarity is 0.99
        if (! $livenessPassedFlag || $livenessScore < $minLiveness) {
            return [
                'success' => false,
                'error_code' => 'LIVENESS_FAILED',
                'message' => 'Liveness anti-spoofing check failed.',
                'liveness_passed' => false,
                'liveness_score' => $livenessScore,
                'attack_type' => $attackType,
                'face_matched' => false,
                'similarity' => $similarity,
                'matched_point_id' => null,
                'inference_ms' => $inferenceMs,
                'model_version' => (string) ($data['model_version'] ?? 'antispf_mn3_minifas_v2'),
                'raw' => $data,
            ];
        }

        // GATE 2 (Identity Layer): Evaluated strictly AFTER liveness passes
        $faceMatched = ($data['face_matched'] ?? false) === true && $similarity >= $minSimilarity;

        if (! $faceMatched) {
            return [
                'success' => false,
                'error_code' => 'FACE_MISMATCH',
                'message' => 'Face similarity below verification threshold.',
                'liveness_passed' => true,
                'liveness_score' => $livenessScore,
                'attack_type' => $attackType,
                'face_matched' => false,
                'similarity' => $similarity,
                'matched_point_id' => $data['matched_point_id'] ?? null,
                'inference_ms' => $inferenceMs,
                'model_version' => (string) ($data['model_version'] ?? 'antispf_mn3_minifas_v2'),
                'raw' => $data,
            ];
        }

        return [
            'success' => true,
            'error_code' => null,
            'message' => 'Liveness and face match verified.',
            'liveness_passed' => true,
            'liveness_score' => $livenessScore,
            'attack_type' => $attackType,
            'face_matched' => true,
            'similarity' => $similarity,
            'matched_point_id' => $data['matched_point_id'] ?? null,
            'inference_ms' => $inferenceMs,
            'model_version' => (string) ($data['model_version'] ?? 'antispf_mn3_minifas_v2'),
            'raw' => $data,
        ];
    }

    /**
     * 1:N Warden Desk Kiosk identification.
     * STRICT SECURITY GATE: Liveness MUST pass independently BEFORE identity match or twin guard is accepted.
     *
     * @param  array<int, string>  $framesBase64
     * @return array<string, mixed>
     */
    public function identify(
        int $hostelId,
        array $framesBase64,
        ?float $minLiveness = null,
        ?float $minSimilarity = null,
        ?float $minMargin = null,
    ): array {
        $minLiveness ??= (float) config('smart_attendance.min_liveness_score', 0.85);
        $minSimilarity ??= (float) config('smart_attendance.min_face_match_1ton', 0.48);
        $minMargin ??= (float) config('smart_attendance.twin_margin_min', 0.08);

        $result = $this->sendSignedRequest(
            method: 'POST',
            path: '/internal/v1/identify',
            payload: [
                'hostel_id' => $hostelId,
                'frames_b64' => array_values($framesBase64),
                'min_liveness' => $minLiveness,
                'min_similarity' => $minSimilarity,
                'min_margin' => $minMargin,
            ],
            timeoutMs: (int) config('smart_attendance.ai_timeout_ms', 1500),
        );

        if (! $result['ok']) {
            return $this->failureResponse($result['error_code'], $result['message'], $result['data']);
        }

        $data = $result['data'];
        $livenessPassedFlag = ($data['liveness_passed'] ?? false) === true;
        $livenessScore = (float) ($data['liveness_score'] ?? 0.0);
        $attackType = (string) ($data['attack_type'] ?? 'NONE');
        $similarity = (float) ($data['similarity'] ?? 0.0);
        $margin = isset($data['margin_over_second']) ? (float) $data['margin_over_second'] : null;
        $inferenceMs = (int) ($data['inference_ms'] ?? 0);

        // GATE 1: Separate Liveness Check
        if (! $livenessPassedFlag || $livenessScore < $minLiveness) {
            return [
                'success' => false,
                'error_code' => 'LIVENESS_FAILED',
                'message' => 'Desk liveness anti-spoofing check failed.',
                'liveness_passed' => false,
                'liveness_score' => $livenessScore,
                'attack_type' => $attackType,
                'identified' => false,
                'student_id' => null,
                'similarity' => $similarity,
                'margin_over_second' => $margin,
                'twin_collision' => false,
                'inference_ms' => $inferenceMs,
                'model_version' => (string) ($data['model_version'] ?? 'antispf_mn3_minifas_v2'),
                'raw' => $data,
            ];
        }

        // GATE 2: Twin / Margin Disambiguation Check
        $twinCollision = ($data['twin_collision'] ?? false) === true
            || ($margin !== null && $margin < $minMargin);

        if ($twinCollision && isset($data['student_id'])) {
            return [
                'success' => false,
                'error_code' => 'TWIN_PIN_REQUIRED',
                'message' => 'Top-2 facial match margin below twin threshold; PIN disambiguation required.',
                'liveness_passed' => true,
                'liveness_score' => $livenessScore,
                'attack_type' => $attackType,
                'identified' => false,
                'student_id' => (int) $data['student_id'],
                'similarity' => $similarity,
                'margin_over_second' => $margin,
                'twin_collision' => true,
                'inference_ms' => $inferenceMs,
                'model_version' => (string) ($data['model_version'] ?? 'antispf_mn3_minifas_v2'),
                'raw' => $data,
            ];
        }

        // GATE 3: 1:N Identification Threshold
        $identified = ($data['identified'] ?? false) === true
            && isset($data['student_id'])
            && $similarity >= $minSimilarity;

        if (! $identified) {
            return [
                'success' => false,
                'error_code' => 'FACE_NOT_IDENTIFIED',
                'message' => 'No matching enrolled face found above 1:N threshold.',
                'liveness_passed' => true,
                'liveness_score' => $livenessScore,
                'attack_type' => $attackType,
                'identified' => false,
                'student_id' => null,
                'similarity' => $similarity,
                'margin_over_second' => $margin,
                'twin_collision' => false,
                'inference_ms' => $inferenceMs,
                'model_version' => (string) ($data['model_version'] ?? 'antispf_mn3_minifas_v2'),
                'raw' => $data,
            ];
        }

        return [
            'success' => true,
            'error_code' => null,
            'message' => 'Liveness and 1:N identification verified.',
            'liveness_passed' => true,
            'liveness_score' => $livenessScore,
            'attack_type' => $attackType,
            'identified' => true,
            'student_id' => (int) $data['student_id'],
            'similarity' => $similarity,
            'margin_over_second' => $margin,
            'twin_collision' => false,
            'inference_ms' => $inferenceMs,
            'model_version' => (string) ($data['model_version'] ?? 'antispf_mn3_minifas_v2'),
            'raw' => $data,
        ];
    }

    /**
     * Upsert student embedding vectors into the AI vector store (FAISS/Qdrant).
     *
     * @param  array<int, array<string, mixed>>  $points
     * @return array<string, mixed>
     */
    public function upsertVectors(int $studentId, ?int $hostelId, array $points): array
    {
        $result = $this->sendSignedRequest(
            method: 'POST',
            path: '/internal/v1/vectors/upsert',
            payload: [
                'student_id' => $studentId,
                'hostel_id' => $hostelId,
                'points' => array_values($points),
            ],
            timeoutMs: 1500,
        );

        if (! $result['ok']) {
            return $this->failureResponse($result['error_code'], $result['message'], $result['data']);
        }

        return [
            'success' => true,
            'error_code' => null,
            'upserted' => (int) ($result['data']['upserted'] ?? count($points)),
            'raw' => $result['data'],
        ];
    }

    /**
     * Purge all vectors for a student from the AI vector store (DPDP erasure).
     *
     * @return array<string, mixed>
     */
    public function deleteStudentVectors(int $studentId): array
    {
        $result = $this->sendSignedRequest(
            method: 'DELETE',
            path: "/internal/v1/vectors/student/{$studentId}",
            payload: null,
            timeoutMs: 1500,
        );

        if (! $result['ok']) {
            return $this->failureResponse($result['error_code'], $result['message'], $result['data']);
        }

        return [
            'success' => true,
            'error_code' => null,
            'deleted_points' => (int) ($result['data']['deleted_points'] ?? 0),
            'raw' => $result['data'],
        ];
    }

    /**
     * Check FastAPI AI microservice health status.
     *
     * @return array<string, mixed>
     */
    public function health(): array
    {
        $result = $this->sendSignedRequest(
            method: 'GET',
            path: '/internal/v1/health',
            payload: null,
            timeoutMs: 500,
        );

        if (! $result['ok']) {
            return $this->failureResponse($result['error_code'], $result['message'], $result['data']);
        }

        return array_merge(['success' => true, 'error_code' => null], $result['data']);
    }

    /**
     * Compute HMAC-SHA256 signature headers matching FastAPI internal security verification.
     *
     * @return array<string, string>
     */
    public function buildSignedHeaders(string $method, string $path, string $rawBody = ''): array
    {
        $timestamp = (string) time();
        $nonce = (string) Str::uuid();
        $secret = (string) config('smart_attendance.ai_hmac_secret', '');

        $canonical = strtoupper($method) . $path . $timestamp . $nonce . hash('sha256', $rawBody);
        $signature = hash_hmac('sha256', $canonical, $secret);

        return [
            'X-Service-Timestamp' => $timestamp,
            'X-Service-Nonce' => $nonce,
            'X-Service-Signature' => $signature,
            'Accept' => 'application/json',
        ];
    }

    /**
     * @param  array<string, mixed>|null  $payload
     * @return array{ok: bool, error_code: string, message: string, data: array<string, mixed>}
     */
    private function sendSignedRequest(string $method, string $path, ?array $payload, int $timeoutMs): array
    {
        $baseUrl = rtrim((string) config('smart_attendance.ai_service_url', 'http://127.0.0.1:8001'), '/');
        $url = $baseUrl . $path;
        $rawBody = $payload !== null ? json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) : '';
        $headers = $this->buildSignedHeaders($method, $path, $rawBody);

        try {
            $pending = Http::timeout(max(0.5, $timeoutMs / 1000))
                ->withHeaders($headers);

            /** @var Response $response */
            $response = match (strtoupper($method)) {
                'GET' => $pending->get($url),
                'DELETE' => $pending->delete($url),
                default => $pending->withBody($rawBody, 'application/json')->post($url),
            };

            $decoded = $response->json();
            $data = is_array($decoded) ? $decoded : [];

            if ($response->successful()) {
                return [
                    'ok' => true,
                    'error_code' => '',
                    'message' => 'OK',
                    'data' => $data,
                ];
            }

            $errorCode = (string) ($data['error_code'] ?? $data['detail']['error_code'] ?? match ($response->status()) {
                401, 403 => 'AI_AUTH_REJECTED',
                409 => 'DUPLICATE_IDENTITY_DETECTED',
                422 => 'QUALITY_GATE_FAILED',
                503 => 'AI_SERVICE_DEGRADED',
                default => 'AI_SERVICE_ERROR',
            });

            $message = (string) ($data['message'] ?? $data['detail']['message'] ?? $data['detail'] ?? "AI gateway HTTP {$response->status()}");

            return [
                'ok' => false,
                'error_code' => $errorCode,
                'message' => $message,
                'data' => $data,
            ];
        } catch (ConnectionException $e) {
            return [
                'ok' => false,
                'error_code' => 'AI_SERVICE_UNAVAILABLE',
                'message' => 'Biometric AI service connection failed: ' . $e->getMessage(),
                'data' => [],
            ];
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'error_code' => 'AI_SERVICE_ERROR',
                'message' => 'Biometric AI request failed: ' . $e->getMessage(),
                'data' => [],
            ];
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function failureResponse(string $errorCode, string $message, array $data = []): array
    {
        return [
            'success' => false,
            'error_code' => $errorCode,
            'message' => $message,
            'liveness_passed' => false,
            'liveness_score' => (float) ($data['liveness_score'] ?? 0.0),
            'attack_type' => (string) ($data['attack_type'] ?? 'NONE'),
            'face_matched' => false,
            'identified' => false,
            'similarity' => (float) ($data['similarity'] ?? 0.0),
            'inference_ms' => (int) ($data['inference_ms'] ?? 0),
            'model_version' => (string) ($data['model_version'] ?? 'antispf_mn3_minifas_v2'),
            'raw' => $data,
        ];
    }
}
