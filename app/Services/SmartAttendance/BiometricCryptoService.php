<?php

namespace App\Services\SmartAttendance;

use App\Models\FaceEmbedding;
use App\Models\FaceProfile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class BiometricCryptoService
{
    private const ENVELOPE_MAGIC = "SA01";

    private const CIPHER = 'aes-256-gcm';

    private const IV_LENGTH = 12;

    private const TAG_LENGTH = 16;

    private const DEK_LENGTH = 32;

    public function __construct(
        private readonly AuditChainService $auditChain,
        private readonly FaceAuthGatewayService $faceGateway,
    ) {}

    /**
     * Encrypt raw biometric bytes/string using AES-256-GCM two-tier envelope encryption.
     *
     * @return array{ciphertext: string, kms_key_id: string}
     */
    public function encrypt(string $plaintext, int|string $studentId, int|string $profileVersion = 1): array
    {
        $aad = $this->buildAad($studentId, $profileVersion);
        $dek = random_bytes(self::DEK_LENGTH);
        $dataIv = random_bytes(self::IV_LENGTH);
        $dataTag = '';

        $encryptedData = openssl_encrypt(
            $plaintext,
            self::CIPHER,
            $dek,
            OPENSSL_RAW_DATA,
            $dataIv,
            $dataTag,
            $aad,
            self::TAG_LENGTH
        );

        if ($encryptedData === false || strlen($dataTag) !== self::TAG_LENGTH) {
            throw new RuntimeException('AES-256-GCM payload encryption failed.');
        }

        [$wrappedDekBlob, $kmsKeyId] = $this->wrapDek($dek, $aad);

        // Self-contained envelope: magic(4) | wrap_len(2) | wrapped_dek | data_iv(12) | data_tag(16) | ciphertext
        $binaryEnvelope = self::ENVELOPE_MAGIC
            . pack('n', strlen($wrappedDekBlob))
            . $wrappedDekBlob
            . $dataIv
            . $dataTag
            . $encryptedData;

        return [
            'ciphertext' => base64_encode($binaryEnvelope),
            'kms_key_id' => $kmsKeyId,
        ];
    }

    /**
     * Decrypt an AES-256-GCM envelope ciphertext, verifying AAD (student_id|profile_version) and tag.
     */
    public function decrypt(string $envelope, int|string $studentId, int|string $profileVersion = 1): string
    {
        if ($envelope === '' || Str::startsWith($envelope, 'SHREDDED:')) {
            throw new RuntimeException('Biometric record has been crypto-shredded and cannot be decrypted.');
        }

        $raw = str_starts_with($envelope, self::ENVELOPE_MAGIC)
            ? $envelope
            : base64_decode($envelope, true);

        if ($raw === false || strlen($raw) < 4 + 2 + self::IV_LENGTH + self::TAG_LENGTH) {
            throw new RuntimeException('Invalid biometric ciphertext envelope.');
        }

        if (substr($raw, 0, 4) !== self::ENVELOPE_MAGIC) {
            throw new RuntimeException('Unsupported biometric envelope version.');
        }

        $unpacked = unpack('nlen', substr($raw, 4, 2));
        $wrapLen = (int) ($unpacked['len'] ?? 0);
        $offset = 6;

        if ($wrapLen <= 0 || strlen($raw) < $offset + $wrapLen + self::IV_LENGTH + self::TAG_LENGTH) {
            throw new RuntimeException('Corrupted biometric envelope header.');
        }

        $wrappedDekBlob = substr($raw, $offset, $wrapLen);
        $offset += $wrapLen;

        $dataIv = substr($raw, $offset, self::IV_LENGTH);
        $offset += self::IV_LENGTH;

        $dataTag = substr($raw, $offset, self::TAG_LENGTH);
        $offset += self::TAG_LENGTH;

        $encryptedData = substr($raw, $offset);

        $aad = $this->buildAad($studentId, $profileVersion);
        $dek = $this->unwrapDek($wrappedDekBlob, $aad);

        $plaintext = openssl_decrypt(
            $encryptedData,
            self::CIPHER,
            $dek,
            OPENSSL_RAW_DATA,
            $dataIv,
            $dataTag,
            $aad
        );

        if ($plaintext === false) {
            throw new RuntimeException('Biometric decryption failed: authentication tag or AAD mismatch.');
        }

        return $plaintext;
    }

    /**
     * Pack a 128-D float embedding vector into compact float32 bytes and encrypt it.
     *
     * @param  array<int, float|int>  $vector
     * @return array{ciphertext: string, kms_key_id: string}
     */
    public function encryptEmbedding(array $vector, int|string $studentId, int|string $profileVersion = 1): array
    {
        if (empty($vector)) {
            throw new RuntimeException('Cannot encrypt an empty embedding vector.');
        }

        $floats = array_map(static fn (mixed $v): float => (float) $v, array_values($vector));
        $packed = pack('g*', ...$floats);

        return $this->encrypt($packed, $studentId, $profileVersion);
    }

    /**
     * Decrypt an encrypted embedding envelope back into a float array.
     *
     * @return array<int, float>
     */
    public function decryptEmbedding(string $envelope, int|string $studentId, int|string $profileVersion = 1): array
    {
        $packed = $this->decrypt($envelope, $studentId, $profileVersion);

        if ($packed === '' || (strlen($packed) % 4) !== 0) {
            throw new RuntimeException('Decrypted embedding payload has invalid byte alignment.');
        }

        $unpacked = unpack('g*', $packed);

        return $unpacked === false ? [] : array_values($unpacked);
    }

    /**
     * Perform DPDP Act Section 6(4) / Section 8(7) cryptographic erasure ("crypto-shredding")
     * for a student's face profile and all associated embeddings.
     *
     * @return array{
     *     profile_id: int,
     *     student_id: int,
     *     status: string,
     *     shredded_embeddings: int,
     *     audit_log_id: int
     * }
     */
    public function cryptoShredProfile(
        FaceProfile $profile,
        ?int $actorUserId = null,
        string $actorRole = 'system',
        ?string $ipAddress = null,
        bool $deleteEmbeddingRows = false,
    ): array {
        $shreddedCount = 0;

        DB::transaction(function () use ($profile, &$shreddedCount, $deleteEmbeddingRows): void {
            $shredToken = 'SHREDDED:' . bin2hex(random_bytes(24));

            $embeddings = FaceEmbedding::query()
                ->where('face_profile_id', $profile->id)
                ->get();

            foreach ($embeddings as $embedding) {
                $embedding->update([
                    'embedding_encrypted' => $shredToken,
                    'kms_key_id' => 'REVOKED',
                ]);
                $shreddedCount++;
            }

            if ($deleteEmbeddingRows && $shreddedCount > 0) {
                FaceEmbedding::query()
                    ->where('face_profile_id', $profile->id)
                    ->delete();
            }

            $profile->update([
                'status' => 'revoked',
                'reference_photo_encrypted_path' => null,
            ]);
        });

        // Best-effort immediate eviction from FAISS/Qdrant in-memory index
        try {
            $this->faceGateway->deleteStudentVectors((int) $profile->student_id);
        } catch (Throwable) {
            // Vector store may be offline in unit tests or maintenance; MySQL record is already shredded.
        }

        $auditLog = $this->auditChain->record(
            action: 'BIOMETRIC_CRYPTO_SHREDDED',
            entityType: 'face_profiles',
            entityId: (int) $profile->id,
            oldValues: ['status' => $profile->getOriginal('status') ?? 'active'],
            newValues: [
                'status' => 'revoked',
                'student_id' => (int) $profile->student_id,
                'shredded_embeddings' => $shreddedCount,
                'kms_key_id' => 'REVOKED',
            ],
            actorUserId: $actorUserId,
            actorRole: $actorRole,
            ipAddress: $ipAddress,
        );

        return [
            'profile_id' => (int) $profile->id,
            'student_id' => (int) $profile->student_id,
            'status' => 'revoked',
            'shredded_embeddings' => $shreddedCount,
            'audit_log_id' => (int) $auditLog->id,
        ];
    }

    public function buildAad(int|string $studentId, int|string $profileVersion): string
    {
        return "{$studentId}|{$profileVersion}";
    }

    /**
     * Wrap a 256-bit DEK using either OpenBao Transit or local HKDF-derived KEK.
     *
     * @return array{0: string, 1: string}
     */
    private function wrapDek(string $dek, string $aad): array
    {
        if (config('smart_attendance.openbao.enabled', false) && config('smart_attendance.openbao.token')) {
            $url = rtrim((string) config('smart_attendance.openbao.url'), '/')
                . '/v1/transit/encrypt/' . config('smart_attendance.openbao.transit_key');

            $response = Http::timeout(2)
                ->withToken((string) config('smart_attendance.openbao.token'))
                ->post($url, [
                    'plaintext' => base64_encode($dek),
                    'context' => base64_encode($aad),
                ]);

            if ($response->successful() && is_string($response->json('data.ciphertext'))) {
                return [
                    'OPENBAO:' . $response->json('data.ciphertext'),
                    (string) config('smart_attendance.openbao.kms_key_id', 'openbao-transit-v1'),
                ];
            }
        }

        $kek = $this->resolveLocalKek();
        $wrapIv = random_bytes(self::IV_LENGTH);
        $wrapTag = '';

        $wrappedDek = openssl_encrypt(
            $dek,
            self::CIPHER,
            $kek,
            OPENSSL_RAW_DATA,
            $wrapIv,
            $wrapTag,
            $aad,
            self::TAG_LENGTH
        );

        if ($wrappedDek === false || strlen($wrapTag) !== self::TAG_LENGTH) {
            throw new RuntimeException('Failed to wrap biometric DEK with KEK.');
        }

        return [
            'LOCAL:' . $wrapIv . $wrapTag . $wrappedDek,
            (string) config('smart_attendance.openbao.kms_key_id', 'local-hkdf-kek-v1'),
        ];
    }

    private function unwrapDek(string $wrappedDekBlob, string $aad): string
    {
        if (Str::startsWith($wrappedDekBlob, 'OPENBAO:')) {
            $vaultCiphertext = substr($wrappedDekBlob, 8);
            $url = rtrim((string) config('smart_attendance.openbao.url'), '/')
                . '/v1/transit/decrypt/' . config('smart_attendance.openbao.transit_key');

            $response = Http::timeout(2)
                ->withToken((string) config('smart_attendance.openbao.token'))
                ->post($url, [
                    'ciphertext' => $vaultCiphertext,
                    'context' => base64_encode($aad),
                ]);

            $b64Plain = $response->json('data.plaintext');
            $dek = is_string($b64Plain) ? base64_decode($b64Plain, true) : false;

            if (! $response->successful() || $dek === false || strlen($dek) !== self::DEK_LENGTH) {
                throw new RuntimeException('OpenBao Transit DEK unwrap failed.');
            }

            return $dek;
        }

        if (! Str::startsWith($wrappedDekBlob, 'LOCAL:')) {
            throw new RuntimeException('Unknown DEK wrap format.');
        }

        $payload = substr($wrappedDekBlob, 6);
        if (strlen($payload) !== self::IV_LENGTH + self::TAG_LENGTH + self::DEK_LENGTH) {
            throw new RuntimeException('Corrupted wrapped DEK length.');
        }

        $wrapIv = substr($payload, 0, self::IV_LENGTH);
        $wrapTag = substr($payload, self::IV_LENGTH, self::TAG_LENGTH);
        $wrappedDek = substr($payload, self::IV_LENGTH + self::TAG_LENGTH);

        $dek = openssl_decrypt(
            $wrappedDek,
            self::CIPHER,
            $this->resolveLocalKek(),
            OPENSSL_RAW_DATA,
            $wrapIv,
            $wrapTag,
            $aad
        );

        if ($dek === false || strlen($dek) !== self::DEK_LENGTH) {
            throw new RuntimeException('Biometric DEK unwrap failed: KEK or AAD mismatch.');
        }

        return $dek;
    }

    private function resolveLocalKek(): string
    {
        $configured = (string) config('smart_attendance.encryption_kek', '');
        if ($configured === '') {
            $appKey = (string) config('app.key', 'cttc-smart-attendance-fallback-app-key');
            $raw = Str::startsWith($appKey, 'base64:')
                ? (base64_decode(substr($appKey, 7), true) ?: $appKey)
                : $appKey;

            return hash_hkdf('sha256', $raw, self::DEK_LENGTH, 'smart-attendance-kek-v1');
        }

        if (Str::startsWith($configured, 'base64:')) {
            $decoded = base64_decode(substr($configured, 7), true);
            if ($decoded !== false && strlen($decoded) === self::DEK_LENGTH) {
                return $decoded;
            }
            if ($decoded !== false) {
                return hash_hkdf('sha256', $decoded, self::DEK_LENGTH, 'smart-attendance-kek-v1');
            }
        }

        if (ctype_xdigit($configured) && strlen($configured) === 64) {
            $bin = hex2bin($configured);
            if ($bin !== false) {
                return $bin;
            }
        }

        return hash_hkdf('sha256', $configured, self::DEK_LENGTH, 'smart-attendance-kek-v1');
    }
}
