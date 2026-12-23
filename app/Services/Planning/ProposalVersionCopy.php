<?php

namespace App\Services\Planning;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use stdClass;

/** Internal copy-on-write helper. Caller owns the locked document transaction. */
class ProposalVersionCopy
{
    public function copy(stdClass $source, array $snapshot, User $actor, int $number, string $kind, string $reason, ?int $requestId = null): int
    {
        $id = DB::table('document_versions')->insertGetId([
            'document_id' => $source->document_id,
            'parent_version_id' => $source->id,
            'template_version_id' => $source->template_version_id,
            'version_no' => $number,
            'version_kind' => $kind,
            'status' => 'DRAFT',
            'reason' => $reason,
            'addendum_request_id' => $requestId,
            'narrative_json' => json_encode($snapshot['narrative'], JSON_THROW_ON_ERROR),
            'created_by' => $actor->id,
        ]);

        foreach ($snapshot['programs'] as $program) {
            $new = DB::table('work_program_versions')->insertGetId([
                'document_version_id' => $id,
                ...collect($program)->only(['proposal_document_id', 'work_program_id', 'category_id', 'title', 'background', 'objective', 'priority', 'planned_output', 'support_needed', 'disposition', 'removal_reason'])->all(),
            ]);

            foreach ([
                'schedules' => ['program_schedules', ['start_date', 'end_date', 'description']],
                'targets' => ['program_targets', ['label', 'target_value', 'unit', 'target_text']],
                'participants' => ['program_participants', ['participant_unit_period_id', 'planned_contribution', 'can_input_contribution']],
                'pics' => ['program_pic_assignments', ['user_id', 'participant_unit_period_id', 'responsibility']],
            ] as $key => [$table, $fields]) {
                foreach ($program[$key] as $row) {
                    DB::table($table)->insert(['program_version_id' => $new, ...collect($row)->only($fields)->all()]);
                }
            }
        }

        return $id;
    }
}
