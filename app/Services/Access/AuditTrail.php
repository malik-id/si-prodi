<?php

namespace App\Services\Access;

use App\Models\AuditLog;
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
}
