<?php

namespace App\Services\Planning;

use App\Models\UnitPeriod;
use App\Models\User;
use App\Services\Academic\AcademicReadService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use stdClass;

class ProposalSnapshot
{
    public function __construct(private AcademicReadService $academic) {}

    /** Caller holds the period/document locks. Persist canonical JSON, not live references. */
    public function capture(User $actor, int $context, UnitPeriod $unit, array $plan): int
    {
        $at = now('UTC');
        $instant = $at->format('Y-m-d H:i:s.u');
        $profile = $unit->unit->profileVersions()->where('valid_from', '<=', $instant)
            ->where(fn ($query) => $query->whereNull('valid_to')->orWhere('valid_to', '>', $instant))->sole();
        $summary = $this->academic->summary($actor, $context, $unit->academicPeriod, $unit->id, $at);
        $version = $plan['version'];
        $addendum = $plan['addendum'] ?? null;
        $payload = [
            'schema_version' => 1,
            'document_id' => $version->document_id,
            'version_id' => $version->id,
            'version_no' => $version->version_no,
            'version_kind' => $version->version_kind,
            'parent_version_id' => $version->parent_version_id,
            'addendum' => $addendum,
            'unit_period_id' => $unit->id,
            'unit_name' => $unit->unit->name,
            'unit_code' => $unit->unit->code,
            'faculty_name' => $unit->parent?->unit->name,
            'university_name' => $unit->academicPeriod->university->name,
            'period_label' => $unit->academicPeriod->label(),
            'cutoff_at' => $instant,
            'late_submission' => $unit->academicPeriod->deadlinePassed('PROPOSAL', $at),
            'profile_version_id' => $profile->id,
            'profile' => $profile->profile_json,
            'academic' => $summary,
            'template_id' => $plan['template']->id,
            'template_sha256' => $plan['template']->sha256,
            'template' => json_decode($plan['template']->display_config, true, 512, JSON_THROW_ON_ERROR),
            'narrative' => $plan['narrative'],
            'programs' => $plan['programs']->values()->all(),
            'submitted_by' => $actor->id,
            'submitter_name' => $actor->name,
            'submitter_assignment_id' => $context,
        ];
        $canonical = $this->canonical(json_decode(json_encode($payload, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR));

        return DB::table('document_snapshots')->insertGetId([
            'document_version_id' => $version->id,
            'baseline_version_id' => $addendum['baseline_version_id'] ?? null,
            'plan_version_id' => $addendum['source_version_id'] ?? null,
            'cutoff_at' => $instant,
            'schema_version' => 1,
            'payload' => $canonical,
            'sha256' => hash('sha256', $canonical),
        ]);
    }

    public function read(stdClass $version, UnitPeriod $unit): array
    {
        $record = DB::table('document_snapshots')->where('document_version_id', $version->id)->first();

        if (! $record) {
            $this->reject();
        }

        $payload = json_decode($record->payload, true, 512, JSON_THROW_ON_ERROR);

        if (! hash_equals($record->sha256, hash('sha256', $this->canonical($payload)))
            || ($payload['schema_version'] ?? null) !== 1
            || ($payload['document_id'] ?? null) !== $version->document_id
            || ($payload['version_id'] ?? null) !== $version->id
            || ($payload['unit_period_id'] ?? null) !== $unit->id
            || ($payload['addendum']['request_id'] ?? null) !== $version->addendum_request_id
            || ($payload['addendum']['baseline_version_id'] ?? null) !== $record->baseline_version_id
            || ($payload['addendum']['source_version_id'] ?? null) !== $record->plan_version_id) {
            $this->reject();
        }

        return $payload;
    }

    private function canonical(array $payload): string
    {
        $sort = function (array $value) use (&$sort): array {
            if (! array_is_list($value)) {
                ksort($value, SORT_STRING);
            }

            foreach ($value as &$item) {
                if (is_array($item)) {
                    $item = $sort($item);
                }
            }
            unset($item);

            return $value;
        };

        return json_encode($sort($payload), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function reject(): never
    {
        throw ValidationException::withMessages(['snapshot' => 'Snapshot pengajuan tidak tersedia atau integritasnya tidak sesuai.']);
    }
}
