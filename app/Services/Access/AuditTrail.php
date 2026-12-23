<?php

namespace App\Services\Access;

use App\Enums\PeriodStatus;
use App\Models\AuditLog;
use App\Models\UnitPeriod;
use Illuminate\Support\Str;

class AuditTrail
{
    /**
     * Deliberately accepts only identifiers and state flags. Never pass
     * credentials, email addresses, names, request bodies or file contents.
     */
    public function record(string $action, string $objectType, ?int $objectId, ?int $actorId = null, ?int $unitId = null, array $state = []): AuditLog
    {
        $allowed = ['role_id', 'assignment_id', 'subject_user_id', 'unit_id', 'parent_id', 'active', 'version_no', 'delegated_from_id'];
        $safe = array_filter(
            array_intersect_key($state, array_flip($allowed)),
            fn ($value) => is_int($value) || is_bool($value) || $value === null,
        );

        return AuditLog::query()->forceCreate([
            'actor_user_id' => $actorId,
            'unit_period_id' => null,
            'unit_id' => $unitId,
            'action' => $action,
            'object_type' => $objectType,
            'object_id' => $objectId,
            'correlation_id' => (string) Str::uuid(),
            'changes' => $safe === [] ? null : $safe,
            'occurred_at' => now('UTC'),
        ]);
    }

    /**
     * Only validated period-operation metadata. The reopening rationale is
     * stored in authorization_requests; audit keeps its immutable reference.
     */
    public function period(string $action, int $actorId, int $assignmentId, int $unitId, int $periodId, ?UnitPeriod $unitPeriod = null, ?PeriodStatus $from = null, ?PeriodStatus $to = null, ?int $requestId = null, ?string $closureReason = null): AuditLog
    {
        $changes = array_filter([
            'assignment_id' => $assignmentId,
            'academic_period_id' => $periodId,
            'from_status' => $from?->value,
            'to_status' => $to?->value,
            'authorization_request_id' => $requestId,
            'closure_reason' => $closureReason,
        ], fn ($value) => $value !== null);

        return AuditLog::query()->forceCreate([
            'actor_user_id' => $actorId,
            'unit_period_id' => $unitPeriod?->id,
            'unit_id' => $unitId,
            'action' => $action,
            'object_type' => $unitPeriod ? 'unit_period' : 'academic_period',
            'object_id' => $unitPeriod?->id ?? $periodId,
            'correlation_id' => (string) Str::uuid(),
            'changes' => $changes,
            'occurred_at' => now('UTC'),
        ]);
    }

    public function academic(string $action, string $objectType, int $objectId, ?int $actorId, ?int $assignmentId, UnitPeriod $unitPeriod, array $counts = []): AuditLog
    {
        $safe = array_filter(array_intersect_key($counts, array_flip(['valid', 'invalid', 'duplicate', 'imported', 'purged'])), fn ($value) => is_int($value));

        return AuditLog::query()->forceCreate([
            'actor_user_id' => $actorId,
            'unit_period_id' => $unitPeriod->id,
            'unit_id' => $unitPeriod->unit_id,
            'action' => $action,
            'object_type' => $objectType,
            'object_id' => $objectId,
            'correlation_id' => (string) Str::uuid(),
            'changes' => ['assignment_id' => $assignmentId, ...$safe],
            'occurred_at' => now('UTC'),
        ]);
    }

    public function planning(string $action, string $objectType, int $objectId, int $actorId, int $assignmentId, UnitPeriod $unitPeriod, ?int $versionId = null): AuditLog
    {
        return AuditLog::query()->forceCreate([
            'actor_user_id' => $actorId,
            'unit_period_id' => $unitPeriod->id,
            'unit_id' => $unitPeriod->unit_id,
            'action' => $action,
            'object_type' => $objectType,
            'object_id' => $objectId,
            'correlation_id' => (string) Str::uuid(),
            'changes' => ['assignment_id' => $assignmentId, 'document_version_id' => $versionId],
            'occurred_at' => now('UTC'),
        ]);
    }
}
