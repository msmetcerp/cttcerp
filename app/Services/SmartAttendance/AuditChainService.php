<?php

namespace App\Services\SmartAttendance;

use App\Models\AuditLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AuditChainService
{
    public const GENESIS_HASH = '0000000000000000000000000000000000000000000000000000000000000000';

    /**
     * Append an immutable, SHA-256 hash-chained record to audit_logs.
     *
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function record(
        string $action,
        string $entityType,
        int $entityId,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $actorUserId = null,
        string $actorRole = 'system',
        ?string $ipAddress = null,
    ): AuditLog {
        return Cache::lock('audit_chain:append', 5)->block(5, function () use (
            $action,
            $entityType,
            $entityId,
            $oldValues,
            $newValues,
            $actorUserId,
            $actorRole,
            $ipAddress
        ): AuditLog {
            return DB::transaction(function () use (
                $action,
                $entityType,
                $entityId,
                $oldValues,
                $newValues,
                $actorUserId,
                $actorRole,
                $ipAddress
            ): AuditLog {
                $latest = AuditLog::query()
                    ->orderByDesc('id')
                    ->lockForUpdate()
                    ->first();

                $prevHash = $latest?->record_hash ?? self::GENESIS_HASH;
                $createdAtUtc = Carbon::now('UTC')->startOfSecond();
                $createdAtApp = $createdAtUtc->copy()->timezone((string) config('app.timezone', 'UTC'));

                $recordHash = $this->computeRecordHash(
                    prevHash: $prevHash,
                    actorUserId: $actorUserId,
                    actorRole: $actorRole,
                    action: $action,
                    entityType: $entityType,
                    entityId: $entityId,
                    oldValues: $oldValues,
                    newValues: $newValues,
                    ipAddress: $ipAddress,
                    createdAtUtc: $createdAtUtc->format('Y-m-d H:i:s'),
                );

                return AuditLog::create([
                    'actor_user_id' => $actorUserId,
                    'actor_role' => $actorRole,
                    'action' => $action,
                    'entity_type' => $entityType,
                    'entity_id' => $entityId,
                    'old_values' => $oldValues,
                    'new_values' => $newValues,
                    'ip_address' => $ipAddress,
                    'prev_hash' => $prevHash,
                    'record_hash' => $recordHash,
                    'created_at' => $createdAtApp,
                ]);
            }, 3);
        });
    }

    /**
     * Audit the entire audit_logs hash chain from genesis to head.
     *
     * @return array{
     *     valid: bool,
     *     total_records: int,
     *     verified_records: int,
     *     head_hash: string,
     *     errors: array<int, array<string, mixed>>
     * }
     */
    public function verifyIntegrity(): array
    {
        $expectedPrevHash = self::GENESIS_HASH;
        $total = 0;
        $verified = 0;
        $errors = [];

        AuditLog::query()
            ->orderBy('id')
            ->chunkById(500, function ($rows) use (&$expectedPrevHash, &$total, &$verified, &$errors): void {
                foreach ($rows as $row) {
                    $total++;
                    $rowValid = true;

                    if (! hash_equals($expectedPrevHash, (string) $row->prev_hash)) {
                        $errors[] = [
                            'audit_log_id' => $row->id,
                            'type' => 'PREV_HASH_MISMATCH',
                            'expected' => $expectedPrevHash,
                            'actual' => $row->prev_hash,
                        ];
                        $rowValid = false;
                    }

                    $rawCreatedAt = $row->getRawOriginal('created_at');
                    $appTz = (string) config('app.timezone', 'UTC');
                    if (is_string($rawCreatedAt) && $rawCreatedAt !== '') {
                        $createdAtUtc = Carbon::parse($rawCreatedAt, $appTz)->utc()->format('Y-m-d H:i:s');
                    } else {
                        $createdAtUtc = $row->created_at instanceof Carbon
                            ? $row->created_at->copy()->utc()->format('Y-m-d H:i:s')
                            : Carbon::parse((string) $row->created_at, $appTz)->utc()->format('Y-m-d H:i:s');
                    }

                    $computedHash = $this->computeRecordHash(
                        prevHash: (string) $row->prev_hash,
                        actorUserId: $row->actor_user_id !== null ? (int) $row->actor_user_id : null,
                        actorRole: (string) $row->actor_role,
                        action: (string) $row->action,
                        entityType: (string) $row->entity_type,
                        entityId: (int) $row->entity_id,
                        oldValues: $this->normalizeJsonValue($row->old_values),
                        newValues: $this->normalizeJsonValue($row->new_values),
                        ipAddress: $row->ip_address !== null ? (string) $row->ip_address : null,
                        createdAtUtc: $createdAtUtc,
                    );

                    if (! hash_equals($computedHash, (string) $row->record_hash)) {
                        $errors[] = [
                            'audit_log_id' => $row->id,
                            'type' => 'RECORD_HASH_MISMATCH',
                            'expected' => $computedHash,
                            'actual' => $row->record_hash,
                        ];
                        $rowValid = false;
                    }

                    if ($rowValid) {
                        $verified++;
                    }

                    $expectedPrevHash = (string) $row->record_hash;
                }
            });

        return [
            'valid' => empty($errors),
            'total_records' => $total,
            'verified_records' => $verified,
            'head_hash' => $expectedPrevHash,
            'errors' => $errors,
        ];
    }

    /**
     * Compute the deterministic SHA-256 digest for an audit_logs row.
     *
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function computeRecordHash(
        string $prevHash,
        ?int $actorUserId,
        string $actorRole,
        string $action,
        string $entityType,
        int $entityId,
        ?array $oldValues,
        ?array $newValues,
        ?string $ipAddress,
        string $createdAtUtc,
    ): string {
        $payload = json_encode([
            'old_values' => $oldValues !== null ? $this->canonicalize($oldValues) : null,
            'new_values' => $newValues !== null ? $this->canonicalize($newValues) : null,
            'ip_address' => $ipAddress,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        $segments = [
            $prevHash,
            $actorUserId !== null ? (string) $actorUserId : 'null',
            $actorRole,
            $action,
            $entityType,
            (string) $entityId,
            $payload,
            $createdAtUtc,
        ];

        return hash('sha256', implode('|', $segments));
    }

    /**
     * @return array<string, mixed>|null
     */
    private function normalizeJsonValue(mixed $value): ?array
    {
        if ($value === null) {
            return null;
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);

            return is_array($decoded) ? $decoded : null;
        }

        return is_array($value) ? $value : null;
    }

    /**
     * Recursively sort associative array keys for deterministic JSON hashing.
     */
    private function canonicalize(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        if (array_is_list($value)) {
            return array_map(fn (mixed $item): mixed => $this->canonicalize($item), $value);
        }

        ksort($value);

        foreach ($value as $k => $v) {
            $value[$k] = $this->canonicalize($v);
        }

        return $value;
    }
}
