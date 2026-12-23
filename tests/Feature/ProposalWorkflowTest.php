<?php

namespace Tests\Feature;

use App\Enums\RoleCode;
use App\Enums\UnitType;
use App\Models\AcademicPeriod;
use App\Models\OrganizationalUnit;
use App\Models\UnitPeriod;
use App\Models\User;
use App\Models\UserRoleAssignment;
use App\Services\Access\AccessAdministration;
use App\Services\Organization\OrganizationService;
use App\Services\Periods\PeriodAdministration;
use App\Services\Planning\PlanningCatalog;
use App\Services\Planning\PlanningService;
use App\Services\Planning\ProposalSnapshot;
use App\Services\Planning\ProposalWorkflow;
use Database\Seeders\AccessCatalogSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use stdClass;
use Tests\TestCase;

class ProposalWorkflowTest extends TestCase
{
    private PeriodAdministration $periods;

    private OrganizationService $organization;

    private AccessAdministration $accounts;

    private User $admin;

    private int $context;

    private OrganizationalUnit $root;

    private OrganizationalUnit $faculty;

    private OrganizationalUnit $inf;

    private OrganizationalUnit $si;

    private PlanningService $plans;

    private PlanningCatalog $catalog;

    private ProposalWorkflow $workflow;

    private User $head;

    private int $headContext;

    private User $dean;

    private int $deanContext;

    private User $operator;

    private int $operatorContext;

    private AcademicPeriod $period;

    private UnitPeriod $infPeriod;

    private UnitPeriod $siPeriod;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('siprodi_test', DB::connection()->getDatabaseName());
        $this->assertSame('siprodi_test', DB::selectOne('SELECT DATABASE() AS database_name')->database_name);
        DB::beginTransaction();

        config(['siprodi.bootstrap_panel_enabled' => true]);
        $this->seed(AccessCatalogSeeder::class);
        $this->organization = app(OrganizationService::class);
        $this->accounts = app(AccessAdministration::class);
        $this->periods = app(PeriodAdministration::class);

        $university = $this->organization->createUniversity('PERIOD-TEST', 'Universitas Uji Periode');
        $this->root = $university->units()->where('unit_type', UnitType::University->value)->sole();
        $this->faculty = $this->organization->createUnit($university->id, UnitType::Faculty, 'FAC', 'Fakultas Uji', $this->root->id);
        $this->inf = $this->organization->createUnit($university->id, UnitType::StudyProgram, 'INF', 'Informatika Uji', $this->faculty->id);
        $this->si = $this->organization->createUnit($university->id, UnitType::StudyProgram, 'SI', 'Sistem Informasi Uji', $this->faculty->id);
        $this->admin = $this->accounts->bootstrapAdmin('PERIOD-TEST', 'Admin Uji', 'period-admin@example.test', 'FixturePassword12');
        $this->context = $this->assignment($this->admin)->id;
        $this->period = $this->openPeriod();
        $this->infPeriod = $this->unit($this->period, $this->inf);
        $this->siPeriod = $this->unit($this->period, $this->si);
        $this->operator = $this->account(RoleCode::ProgramAdmin, $this->inf, 'academic-operator');
        $this->operatorContext = $this->assignment($this->operator)->id;
        $this->plans = app(PlanningService::class);
        $this->catalog = app(PlanningCatalog::class);
        $this->workflow = app(ProposalWorkflow::class);
        $this->head = $this->account(RoleCode::HeadOfProgram, $this->inf, 'workflow-head');
        $this->headContext = $this->assignment($this->head)->id;
        $this->dean = $this->account(RoleCode::Dean, $this->faculty, 'workflow-dean');
        $this->deanContext = $this->assignment($this->dean)->id;
        $this->initialize();
    }

    protected function tearDown(): void
    {
        $this->travelBack();

        if (DB::transactionLevel() > 0) {
            DB::rollBack(0);
        }

        parent::tearDown();
    }

    public function test_workflow_configuration_is_explicit_and_idempotent(): void
    {
        $this->assertNull($this->workflow->definition($this->infPeriod));
        $this->configure();
        $this->configure();

        $this->assertSame(1, DB::table('workflow_definitions')->count());
        $this->assertSame(1, DB::table('workflow_steps')->count());
        $this->assertNull($this->workflow->definition($this->siPeriod));
    }

    public function test_unconfigured_submission_is_blocked(): void
    {
        $draft = $this->completeDraft();
        $this->expectException(ValidationException::class);
        $this->submit($draft);
    }

    public function test_incomplete_draft_is_not_submitted(): void
    {
        $this->configure();
        $draft = $this->draft();

        try {
            $this->submit($draft);
            $this->fail('Incomplete submission accepted.');
        } catch (ValidationException $exception) {
            $this->assertSame('DRAFT', $this->fresh($draft->id)->status);
            $this->assertSame(0, DB::table('document_snapshots')->count());
        }
    }

    public function test_admin_prodi_cannot_submit_even_complete_draft(): void
    {
        $this->configure();
        $draft = $this->completeDraft();
        $this->expectException(AuthorizationException::class);
        $this->workflow->submit($this->operator, $this->operatorContext, $this->infPeriod->id, $draft->id, $draft->lock_version);
    }

    public function test_submit_freezes_snapshot_and_creates_scoped_review_notification(): void
    {
        $this->configure();
        $draft = $this->completeDraft();
        $this->submit($draft);
        $submitted = $this->fresh($draft->id);
        $snapshot = app(ProposalSnapshot::class)->read($submitted, $this->infPeriod);

        $this->assertSame('SUBMITTED', $submitted->status);
        $this->assertSame($this->head->id, $submitted->submitted_by);
        $this->assertSame($draft->lock_version + 1, $submitted->lock_version);
        $this->assertSame('Informatika Uji', $snapshot['unit_name']);
        $this->assertSame('Program Simulasi', $snapshot['programs'][0]['title']);
        $this->assertSame(0, $snapshot['academic']['students']);
        $this->assertDatabaseHas('document_review_steps', ['document_version_id' => $draft->id, 'reviewer_unit_id' => $this->faculty->id, 'status' => 'ACTIVE']);
        $this->assertDatabaseHas('notifications', ['recipient_user_id' => $this->dean->id, 'type' => 'PROPOSAL_SUBMITTED']);
        $this->assertDatabaseHas('document_events', ['document_version_id' => $draft->id, 'from_status' => 'DRAFT', 'to_status' => 'SUBMITTED']);
        $this->assertNull(DB::table('documents')->where('id', $draft->document_id)->value('active_version_id'));
    }

    public function test_snapshot_preview_remains_stable_after_master_name_changes(): void
    {
        $this->configure();
        $draft = $this->completeDraft();
        $this->submit($draft);
        $this->travel(1)->seconds();
        $this->organization->renameUnit($this->inf->id, 'Informatika Nama Baru');
        $view = $this->plans->preview($this->head, $this->headContext, $this->infPeriod->fresh(), $draft->id);
        $this->assertSame('Informatika Uji', $view['snapshot']['unit_name']);
        $this->assertSame('Program Simulasi', $view['programs']->sole()->title);
    }

    public function test_duplicate_submission_does_not_duplicate_snapshot_or_events(): void
    {
        $this->configure();
        $draft = $this->completeDraft();
        $this->submit($draft);

        try {
            $this->submit($draft);
            $this->fail('Duplicate submission accepted.');
        } catch (ValidationException $exception) {
            $this->assertSame(1, DB::table('document_snapshots')->count());
            $this->assertSame(1, DB::table('document_events')->count());
        }
    }

    public function test_submission_requires_live_reviewer_mandate(): void
    {
        $this->configure();
        $draft = $this->completeDraft();
        $this->accounts->revoke($this->admin, $this->context, $this->deanContext);
        $this->expectException(ValidationException::class);
        $this->submit($draft);
    }

    public function test_review_and_comment_do_not_change_snapshot(): void
    {
        $submitted = $this->submitted();
        $hash = DB::table('document_snapshots')->sole()->sha256;
        $this->decision($submitted, 'start');
        $review = $this->fresh($submitted->id);
        $this->decision($review, 'comment', 'Periksa rincian target.');
        $this->assertSame('IN_REVIEW', $this->fresh($submitted->id)->status);
        $this->assertSame($hash, DB::table('document_snapshots')->sole()->sha256);
        $this->assertDatabaseHas('document_events', ['event_type' => 'COMMENT', 'note' => 'Periksa rincian target.']);
    }

    public function test_revision_creates_new_draft_without_overwriting_old_snapshot_or_program_identity(): void
    {
        $submitted = $this->submitted();
        $this->decision($submitted, 'revise', 'Perjelas target kegiatan.');
        $old = $this->fresh($submitted->id);
        $hash = DB::table('document_snapshots')->sole()->sha256;
        $id = $this->workflow->revise($this->operator, $this->operatorContext, $this->infPeriod->id, $old->id, $old->lock_version);
        $next = $this->fresh($id);
        $this->assertSame('REVISION_REQUIRED', $this->fresh($old->id)->status);
        $this->assertSame('DRAFT', $next->status);
        $this->assertSame(2, $next->version_no);
        $this->assertSame($old->id, $next->parent_version_id);
        $this->assertSame(1, DB::table('work_programs')->count());
        $this->assertSame(2, DB::table('work_program_versions')->count());
        $this->assertSame(2, DB::table('program_schedules')->count());
        $this->assertSame(2, DB::table('program_targets')->count());
        $this->assertSame(2, DB::table('program_pic_assignments')->count());
        $this->assertSame($hash, DB::table('document_snapshots')->sole()->sha256);
        $this->submit($next);
        $this->assertSame(2, DB::table('document_snapshots')->count());
    }

    public function test_review_note_is_required_for_revision(): void
    {
        $submitted = $this->submitted();
        $this->expectException(ValidationException::class);
        $this->decision($submitted, 'revise', ' ');
    }

    public function test_rejection_requires_review_and_remains_terminal(): void
    {
        $submitted = $this->submitted();
        $this->decision($submitted, 'start');
        $this->decision($this->fresh($submitted->id), 'reject', 'Usulan belum memenuhi kebijakan pilot.');
        $rejected = $this->fresh($submitted->id);
        $this->assertSame('REJECTED', $rejected->status);
        $this->assertDatabaseHas('document_review_steps', ['document_version_id' => $submitted->id, 'status' => 'STOPPED']);
        $this->expectException(ValidationException::class);
        $this->workflow->revise($this->operator, $this->operatorContext, $this->infPeriod->id, $rejected->id, $rejected->lock_version);
    }

    public function test_final_approval_is_fail_closed_even_when_review_started(): void
    {
        $submitted = $this->submitted();
        $this->decision($submitted, 'start');
        $review = $this->fresh($submitted->id);

        try {
            $this->decision($review, 'approve');
            $this->fail('Approval bypassed artifact gate.');
        } catch (ValidationException $exception) {
            $this->assertSame('IN_REVIEW', $this->fresh($review->id)->status);
            $document = DB::table('documents')->where('id', $review->document_id)->sole();
            $this->assertNull($document->baseline_version_id);
            $this->assertNull($document->active_version_id);
            $this->assertSame(0, DB::table('report_artifacts')->count());
        }
    }

    public function test_revoked_reviewer_cannot_decide(): void
    {
        $submitted = $this->submitted();
        $this->accounts->revoke($this->admin, $this->context, $this->deanContext);
        $this->expectException(AuthorizationException::class);
        $this->decision($submitted, 'start');
    }

    public function test_tampered_snapshot_is_rejected(): void
    {
        $submitted = $this->submitted();
        DB::table('document_snapshots')->where('document_version_id', $submitted->id)->update(['payload' => '{}']);
        $this->expectException(ValidationException::class);
        $this->decision($submitted, 'start');
    }

    public function test_http_review_inbox_and_cross_scope_protection(): void
    {
        $submitted = $this->submitted();
        $this->actingAs($this->dean)->withSession(['siprodi.assignment_id' => $this->deanContext]);
        $this->get('/workspace/review')->assertOk()->assertSee('PROPOSAL_SUBMITTED');
        $notification = DB::table('notifications')->where('recipient_user_id', $this->dean->id)->sole();
        $this->post('/workspace/review/notifications/'.$notification->id.'/open')->assertRedirect();
        $this->assertNotNull(DB::table('notifications')->where('id', $notification->id)->value('read_at'));
        $this->get('/workspace/review/'.$this->infPeriod->id.'/'.$submitted->id)->assertOk()->assertSee('Mulai review');
        $this->get('/workspace/planning/'.$this->infPeriod->id.'/preview/'.$submitted->id)->assertOk()->assertSee('Snapshot pengajuan');
        $other = $this->account(RoleCode::ProgramAdmin, $this->si, 'other-review');
        $this->actingAs($other)->withSession(['siprodi.assignment_id' => $this->assignment($other)->id]);
        $this->get('/workspace/review/'.$this->infPeriod->id.'/'.$submitted->id)->assertForbidden();
        $this->post('/workspace/review/notifications/'.$notification->id.'/open')->assertNotFound();
    }

    public function test_self_review_is_denied_even_with_separate_dean_mandate(): void
    {
        $submitted = $this->submitted();
        $mandate = $this->accounts->grant($this->admin, $this->context, $this->head->id, $this->faculty->id, RoleCode::Dean);

        $this->expectException(AuthorizationException::class);
        $this->workflow->review($this->head, $mandate->id, $this->infPeriod->id, $submitted->id, $submitted->lock_version, 'start');
    }

    public function test_faculty_submission_requires_separate_policy(): void
    {
        $owner = $this->unit($this->period, $this->faculty);
        $draft = $this->plans->createDraft($this->dean, $this->deanContext, $owner->id);

        $this->expectException(AuthorizationException::class);
        $this->workflow->submit($this->dean, $this->deanContext, $owner->id, $draft->id, $draft->lock_version);
    }

    public function test_stale_review_cannot_repeat_decision(): void
    {
        $submitted = $this->submitted();
        $this->decision($submitted, 'revise', 'Lengkapi narasi.');
        try {
            $this->decision($submitted, 'revise', 'Ulangi catatan.');
            $this->fail('Stale transition accepted.');
        } catch (ValidationException $exception) {
            $this->assertSame(1, DB::table('document_events')->where('event_type', 'REVISE')->count());
        }
    }

    private function configure(): void
    {
        $this->workflow->configure($this->admin, $this->context, $this->unit($this->period, $this->root)->id, $this->infPeriod->id);
    }

    private function completeDraft(): stdClass
    {
        $draft = $this->draft();
        $pic = $this->account(RoleCode::Pic, $this->inf, 'workflow-pic');
        $this->plans->narrative($this->operator, $this->operatorContext, $this->infPeriod->id, $draft->id, 0, $this->narrative());
        $this->plans->saveProgram($this->operator, $this->operatorContext, $this->infPeriod->id, $draft->id, 1, null, $this->program([
            'schedules' => [['start_date' => '2026-09-01', 'end_date' => '2026-09-02']],
            'targets' => [['label' => 'Dokumen', 'target_value' => '1', 'unit' => 'dokumen']],
            'pics' => [['user_id' => $pic->id, 'unit_period_id' => $this->infPeriod->id, 'responsibility' => 'Koordinasi']],
        ]));

        return $this->fresh($draft->id);
    }

    private function submit(stdClass $draft): void
    {
        $this->workflow->submit($this->head, $this->headContext, $this->infPeriod->id, $draft->id, $draft->lock_version);
    }

    private function submitted(): stdClass
    {
        $this->configure();
        $draft = $this->completeDraft();
        $this->submit($draft);

        return $this->fresh($draft->id);
    }

    private function decision(stdClass $version, string $action, ?string $note = null): void
    {
        $this->workflow->review($this->dean, $this->deanContext, $this->infPeriod->id, $version->id, $version->lock_version, $action, $note);
    }

    private function fresh(int $id): stdClass
    {
        return DB::table('document_versions')->find($id);
    }

    private function initialize(): void
    {
        $this->catalog->initialize($this->admin, $this->context, $this->unit($this->period, $this->root)->id);
    }

    private function draft(): stdClass
    {
        return $this->plans->createDraft($this->operator, $this->operatorContext, $this->infPeriod->id);
    }

    private function narrative(): array
    {
        return ['background' => 'Latar belakang uji', 'objectives' => 'Tujuan uji', 'academic_context' => 'Kondisi simulasi', 'support' => '', 'closing' => 'Penutup uji'];
    }

    private function program(array $override = []): array
    {
        return array_replace([
            'code' => 'PK-01', 'category_id' => $this->catalog->categories($this->infPeriod)->first()->id,
            'title' => 'Program Simulasi', 'objective' => 'Tujuan program uji', 'priority' => 'HIGH',
            'planned_output' => 'Luaran program uji',
        ], $override);
    }

    private function schedule(bool $even = false): array
    {
        return [
            'start_year' => 2026,
            'semester' => $even ? 'EVEN' : 'ODD',
            'start_date' => $even ? '2027-02-01' : '2026-08-10',
            'end_date' => $even ? '2027-07-31' : '2027-01-31',
            'proposal_due_at' => $even ? '2027-01-20T16:00' : '2026-07-31T16:00',
            'report_due_at' => $even ? '2027-08-10T16:00' : '2027-02-10T16:00',
        ];
    }

    private function openPeriod(bool $even = false): AcademicPeriod
    {
        $period = $this->periods->create($this->admin, $this->context, $this->schedule($even));
        $this->periods->open($this->admin, $this->context, $period->id);

        return $period->fresh();
    }

    private function unit(AcademicPeriod $period, OrganizationalUnit $unit): UnitPeriod
    {
        return $period->unitPeriods()->where('unit_id', $unit->id)->sole();
    }

    private function account(RoleCode $role, OrganizationalUnit $unit, string $key): User
    {
        return $this->accounts->createAccount($this->admin, $this->context, $unit->id, $role, 'Akun '.$key, $key.'@example.test', 'FixturePassword12');
    }

    private function assignment(User $user): UserRoleAssignment
    {
        return UserRoleAssignment::query()->where('user_id', $user->id)->sole();
    }
}
