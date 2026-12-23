<?php

namespace App\Services\Planning;

use App\Enums\UnitType;
use App\Models\UnitPeriod;
use App\Models\User;
use App\Services\Access\AuditTrail;
use App\Services\Periods\PeriodAccess;
use App\Services\Periods\PeriodWriteGuard;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use stdClass;

class PlanningService
{
    public function __construct(
        private PeriodWriteGuard $guard,
        private PeriodAccess $periods,
        private PlanningAccess $access,
        private PlanningCatalog $catalog,
        private AuditTrail $audit,
        private ProposalSnapshot $snapshots,
        private ProposalAddendum $addenda,
    ) {}

    public function createDraft(User $actor, int $context, int $unitPeriodId): stdClass
    {
        return $this->guard->withinOpenPeriod($actor, $context, $unitPeriodId, 'plan.edit', function (UnitPeriod $unit) use ($actor, $context): stdClass {
            $this->assertOwner($unit);
            $document = $this->document($unit, true);

            if ($document) {
                $draft = DB::table('document_versions')->where('document_id', $document->id)->where('status', 'DRAFT')->first();

                if ($draft) {
                    return $draft;
                }

                $this->reject('document', 'Dokumen sudah memiliki riwayat. Revisi wajib melalui workflow versi baru.');
            }

            $template = $this->catalog->template($unit);

            if (! $template || $this->catalog->categories($unit)->count() !== count(PlanningCatalog::CATEGORIES)) {
                $this->reject('catalog', 'Administrator harus menyiapkan kategori dan template terlebih dahulu.');
            }

            $documentId = DB::table('documents')->insertGetId([
                'unit_period_id' => $unit->id,
                'document_type' => 'PROPOSAL',
            ]);
            $versionId = DB::table('document_versions')->insertGetId([
                'document_id' => $documentId,
                'template_version_id' => $template->id,
                'version_no' => 1,
                'version_kind' => 'INITIAL',
                'status' => 'DRAFT',
                'narrative_json' => json_encode(PlanningInput::narrative([]), JSON_THROW_ON_ERROR),
                'created_by' => $actor->id,
            ]);
            $this->audit->planning('plan.draft_created', 'document', $documentId, $actor->id, $context, $unit, $versionId);

            return DB::table('document_versions')->find($versionId);
        });
    }

    public function narrative(User $actor, int $context, int $unitPeriodId, int $versionId, int $expected, array $input): void
    {
        $this->guard->withinOpenPeriod($actor, $context, $unitPeriodId, 'plan.edit', function (UnitPeriod $unit) use ($actor, $context, $versionId, $expected, $input): void {
            $draft = $this->draft($unit, $versionId, $expected);
            DB::table('document_versions')->where('id', $draft->id)->update([
                'narrative_json' => json_encode(PlanningInput::narrative($input), JSON_THROW_ON_ERROR),
                'lock_version' => $draft->lock_version + 1,
            ]);
            $this->audit->planning('plan.narrative_saved', 'document_version', $draft->id, $actor->id, $context, $unit, $draft->id);
        });
    }

    public function saveProgram(User $actor, int $context, int $unitPeriodId, int $versionId, int $expected, ?int $programId, array $input): int
    {
        return $this->guard->withinOpenPeriod($actor, $context, $unitPeriodId, 'plan.edit', function (UnitPeriod $unit) use ($actor, $context, $versionId, $expected, $programId, $input): int {
            $draft = $this->draft($unit, $versionId, $expected);
            $data = PlanningInput::program($unit, $input);
            $category = $this->catalog->categories($unit)->firstWhere('id', (int) $data['category_id']);

            if (! $category) {
                $this->reject('category_id', 'Kategori tidak berlaku pada unit ini.');
            }

            $participants = $this->access->participants($actor, $context, $unit)->keyBy('id');
            $selected = [];

            foreach ($data['participants'] ?? [] as $participant) {
                $id = (int) $participant['unit_period_id'];

                if (! $participants->has($id) || trim($participant['planned_contribution']) === '') {
                    $this->reject('participants', 'Peserta wajib prodi anak yang aktif pada periode yang sama, beserta kontribusinya.');
                }

                $selected[] = $id;
            }

            $eligiblePics = $this->access->pics($actor, $context, $unit)->keyBy(fn (array $item) => $item['user_id'].':'.$item['unit_period_id']);
            $seen = [];

            foreach ($data['pics'] ?? [] as $pic) {
                $target = (int) $pic['unit_period_id'];
                $key = $pic['user_id'].':'.$target;

                if (! $eligiblePics->has($key) || ($target !== $unit->id && ! in_array($target, $selected, true))
                    || isset($seen[$key]) || trim($pic['responsibility']) === '') {
                    $this->reject('pics', 'PIC harus bermandat aktif, unik, dan berada pada unit pemilik atau peserta terpilih.');
                }

                $seen[$key] = true;
            }

            if ($programId === null) {
                if (DB::table('work_programs')->where('unit_period_id', $unit->id)->where('code', $data['code'])->exists()) {
                    $this->reject('code', 'Kode sudah digunakan dalam periode ini.');
                }

                $programId = DB::table('work_programs')->insertGetId([
                    'unit_period_id' => $unit->id,
                    'proposal_document_id' => $draft->document_id,
                    'code' => $data['code'],
                ]);
            } else {
                $program = DB::table('work_programs')->where('unit_period_id', $unit->id)->where('proposal_document_id', $draft->document_id)
                    ->where('id', $programId)->lockForUpdate()->first();

                if (! $program) {
                    throw new AuthorizationException;
                }

                if ($program->code !== $data['code']) {
                    $this->reject('code', 'Kode identitas kegiatan tidak dapat diganti.');
                }
            }

            $version = DB::table('work_program_versions')->where('document_version_id', $draft->id)->where('work_program_id', $programId)->lockForUpdate()->first();
            $values = [
                'category_id' => $category->id,
                'title' => $data['title'],
                'background' => $data['background'] ?? null,
                'objective' => $data['objective'],
                'priority' => $data['priority'],
                'planned_output' => $data['planned_output'],
                'support_needed' => $data['support_needed'] ?? null,
                'disposition' => 'INCLUDED',
                'removal_reason' => null,
            ];

            if ($version) {
                DB::table('work_program_versions')->where('id', $version->id)->update($values);
                $programVersionId = $version->id;

                // Only mutable draft children are replaced. PIC references
                // participants, so delete them before participant rows.
                foreach (['program_pic_assignments', 'program_participants', 'program_schedules', 'program_targets'] as $table) {
                    DB::table($table)->where('program_version_id', $programVersionId)->delete();
                }
            } else {
                $programVersionId = DB::table('work_program_versions')->insertGetId([
                    'proposal_document_id' => $draft->document_id,
                    'document_version_id' => $draft->id,
                    'work_program_id' => $programId,
                    ...$values,
                ]);
            }

            foreach ($data['schedules'] ?? [] as $row) {
                DB::table('program_schedules')->insert(['program_version_id' => $programVersionId, ...$row]);
            }

            foreach ($data['targets'] ?? [] as $row) {
                DB::table('program_targets')->insert([
                    'program_version_id' => $programVersionId,
                    'label' => trim($row['label']),
                    'target_value' => ($row['target_value'] ?? '') === '' ? null : $row['target_value'],
                    'unit' => $row['unit'] ?? null,
                    'target_text' => $row['target_text'] ?? null,
                ]);
            }

            foreach ($data['participants'] ?? [] as $row) {
                DB::table('program_participants')->insert([
                    'program_version_id' => $programVersionId,
                    'participant_unit_period_id' => $row['unit_period_id'],
                    'planned_contribution' => $row['planned_contribution'],
                    'can_input_contribution' => true,
                ]);
            }

            foreach ($data['pics'] ?? [] as $row) {
                DB::table('program_pic_assignments')->insert([
                    'program_version_id' => $programVersionId,
                    'user_id' => $row['user_id'],
                    'participant_unit_period_id' => (int) $row['unit_period_id'] === $unit->id ? null : $row['unit_period_id'],
                    'responsibility' => $row['responsibility'],
                ]);
            }

            $this->bump($draft);
            $this->audit->planning('plan.program_saved', 'work_program_version', $programVersionId, $actor->id, $context, $unit, $draft->id);

            return $programId;
        });
    }

    public function removeProgram(User $actor, int $context, int $unitPeriodId, int $versionId, int $expected, int $programId, ?string $reason = null): void
    {
        $this->guard->withinOpenPeriod($actor, $context, $unitPeriodId, 'plan.edit', function (UnitPeriod $unit) use ($actor, $context, $versionId, $expected, $programId, $reason): void {
            $draft = $this->draft($unit, $versionId, $expected);
            $record = DB::table('work_program_versions')->where('document_version_id', $draft->id)
                ->where('work_program_id', $programId)->lockForUpdate()->first();

            if (! $record) {
                throw new AuthorizationException;
            }

            if ($record->disposition === 'REMOVED') {
                return;
            }

            $reason = trim((string) $reason);

            if ($draft->version_kind === 'ADDENDUM' && (mb_strlen($reason) < 3 || mb_strlen($reason) > 4000)) {
                $this->reject('removal_reason', 'Alasan pengeluaran kegiatan dari rencana addendum wajib diisi (3–4000 karakter).');
            }

            DB::table('work_program_versions')->where('id', $record->id)->update([
                'disposition' => 'REMOVED', 'removal_reason' => $draft->version_kind === 'ADDENDUM' ? $reason : null,
            ]);
            $this->bump($draft);
            $this->audit->planning('plan.program_removed', 'work_program_version', $record->id, $actor->id, $context, $unit, $draft->id);
        });
    }

    public function preview(User $actor, int $context, UnitPeriod $unit, ?int $versionId = null): array
    {
        $this->periods->requireUnit($actor, $context, $unit->academicPeriod, $unit->id, 'plan.read');
        $this->assertOwner($unit);
        $document = $this->document($unit);
        $version = $document ? DB::table('document_versions')->where('document_id', $document->id)
            ->when($versionId !== null, fn ($query) => $query->where('id', $versionId))->orderByDesc('version_no')->first() : null;

        if ($versionId !== null && ! $version) {
            throw new AuthorizationException;
        }

        $snapshot = null;
        $addendum = null;
        $programs = collect();
        $narrative = [];
        $issues = [];
        $template = null;

        if ($version && $version->status !== 'DRAFT') {
            $snapshot = $this->snapshots->read($version, $unit);
            $narrative = $snapshot['narrative'];
            $addendum = $snapshot['addendum'] ?? null;
            $template = (object) [
                'id' => $snapshot['template_id'],
                'sha256' => $snapshot['template_sha256'],
                'display_config' => json_encode($snapshot['template'], JSON_THROW_ON_ERROR),
            ];
            $programs = collect($snapshot['programs'])->map(function (array $row): object {
                $program = (object) $row;

                foreach (['schedules', 'targets', 'participants', 'pics'] as $key) {
                    $program->$key = collect($row[$key])->map(fn (array $child) => (object) $child);
                }

                return $program;
            });

            return compact('document', 'version', 'programs', 'narrative', 'issues', 'template', 'snapshot', 'addendum');
        }

        if ($version) {
            $narrative = json_decode($version->narrative_json, true, 512, JSON_THROW_ON_ERROR);
            $template = DB::table('report_template_versions')->find($version->template_version_id);
            $programs = DB::table('work_program_versions as v')->join('work_programs as p', 'p.id', '=', 'v.work_program_id')
                ->join('program_categories as c', 'c.id', '=', 'v.category_id')
                ->where('v.document_version_id', $version->id)->where('v.proposal_document_id', $document->id)
                ->select('v.*', 'p.code', 'c.code as category_code', 'c.name as category_name')->orderBy('c.code')->orderBy('p.code')->get();

            $this->children($programs);

            foreach (['background', 'objectives', 'academic_context', 'closing'] as $field) {
                if (trim((string) ($narrative[$field] ?? '')) === '') {
                    $issues[] = 'Narasi '.$field.' belum diisi.';
                }
            }

            $included = $programs->where('disposition', 'INCLUDED');

            if ($included->isEmpty()) {
                $issues[] = 'Belum ada program kerja aktif.';
            }

            $eligibleParticipants = $this->access->participants($actor, $context, $unit)->pluck('id')->all();
            $eligiblePics = $this->access->pics($actor, $context, $unit)->map(fn (array $item) => $item['user_id'].':'.$item['unit_period_id'])->all();

            foreach ($included as $program) {
                foreach (['schedules' => 'jadwal', 'targets' => 'target', 'pics' => 'PIC'] as $key => $label) {
                    if ($program->$key->isEmpty()) {
                        $issues[] = $program->code.': '.$label.' belum diisi.';
                    }
                }

                if ($program->participants->contains(fn ($participant) => ! in_array($participant->participant_unit_period_id, $eligibleParticipants, true))) {
                    $issues[] = $program->code.': terdapat peserta yang tidak lagi eligible.';
                }

                if ($program->pics->contains(fn ($pic) => ! in_array($pic->user_id.':'.($pic->participant_unit_period_id ?? $unit->id), $eligiblePics, true))) {
                    $issues[] = $program->code.': terdapat PIC dengan mandat tidak lagi aktif.';
                }

                if ($program->pics->isNotEmpty() && ! $program->pics->contains(fn ($pic) => $pic->participant_unit_period_id === null)) {
                    $issues[] = $program->code.': PIC utama unit pemilik belum diisi.';
                }
            }
            if ($version->version_kind === 'ADDENDUM') {
                $addendum = $this->addenda->summary($version, $unit, $programs, $narrative);

                if (! $addendum['changes'] && ! $addendum['narrative_changed']) {
                    $issues[] = 'Addendum belum memiliki perubahan substantif terhadap versi aktif.';
                }

                foreach ($addendum['changes'] as $change) {
                    if ($change['type'] === 'REMOVED' && mb_strlen(trim((string) $change['removal_reason'])) < 3) {
                        $issues[] = $change['code'].': alasan pengeluaran kegiatan wajib diisi.';
                    }
                }
            }
        }

        return compact('document', 'version', 'programs', 'narrative', 'issues', 'template', 'snapshot', 'addendum');
    }

    private function children(Collection $programs): void
    {
        $ids = $programs->pluck('id');
        $schedules = DB::table('program_schedules')->whereIn('program_version_id', $ids)->orderBy('start_date')->orderBy('id')->get()->groupBy('program_version_id');
        $targets = DB::table('program_targets')->whereIn('program_version_id', $ids)->orderBy('id')->get()->groupBy('program_version_id');
        $participants = DB::table('program_participants as p')->join('unit_periods as u', 'u.id', '=', 'p.participant_unit_period_id')
            ->join('organizational_units as o', 'o.id', '=', 'u.unit_id')->whereIn('p.program_version_id', $ids)
            ->select('p.*', 'o.name as unit_name')->orderBy('p.id')->get()->groupBy('program_version_id');
        $pics = DB::table('program_pic_assignments as p')->join('users as u', 'u.id', '=', 'p.user_id')
            ->whereIn('p.program_version_id', $ids)->select('p.*', 'u.name as user_name')->orderBy('p.id')->get()->groupBy('program_version_id');

        foreach ($programs as $program) {
            $program->schedules = $schedules->get($program->id, collect());
            $program->targets = $targets->get($program->id, collect());
            $program->participants = $participants->get($program->id, collect());
            $program->pics = $pics->get($program->id, collect());
        }
    }

    private function document(UnitPeriod $unit, bool $lock = false): ?stdClass
    {
        $query = DB::table('documents')->where('unit_period_id', $unit->id)->where('document_type', 'PROPOSAL');

        return ($lock ? $query->lockForUpdate() : $query)->first();
    }

    private function draft(UnitPeriod $unit, int $versionId, int $expected): stdClass
    {
        $this->assertOwner($unit);
        $document = $this->document($unit, true);
        $draft = $document ? DB::table('document_versions')->where('document_id', $document->id)->where('id', $versionId)->lockForUpdate()->first() : null;

        if (! $draft) {
            throw new AuthorizationException;
        }

        if ($draft->status !== 'DRAFT' || (int) $draft->lock_version !== $expected) {
            $this->reject('version', 'Versi bukan draft atau sudah berubah. Muat ulang sebelum mengubah.');
        }

        $this->addenda->lineage($draft, $unit);

        return $draft;
    }

    private function assertOwner(UnitPeriod $unit): void
    {
        if ($unit->unit->unit_type === UnitType::University || ! $unit->requires_proposal) {
            throw new AuthorizationException;
        }
    }

    private function bump(stdClass $draft): void
    {
        DB::table('document_versions')->where('id', $draft->id)->update(['lock_version' => $draft->lock_version + 1]);
    }

    private function reject(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
