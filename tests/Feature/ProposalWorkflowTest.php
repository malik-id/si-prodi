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
use App\Services\Execution\ProgramExecution;
use App\Services\Execution\RealizationAuthorization;
use App\Services\Organization\OrganizationService;
use App\Services\Periods\PeriodAdministration;
use App\Services\Planning\PlanningCatalog;
use App\Services\Planning\PlanningService;
use App\Services\Planning\ProposalAddendum;
use App\Services\Planning\ProposalArtifacts;
use App\Services\Planning\ProposalSnapshot;
use App\Services\Planning\ProposalWorkflow;
use Carbon\CarbonImmutable;
use Database\Seeders\AccessCatalogSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use stdClass;
use Tests\TestCase;
use ZipArchive;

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

    public function test_real_renderer_and_approval_establish_immutable_baseline(): void
    {
        Storage::fake('private');
        $submitted = $this->submitted();
        $this->decision($submitted, 'start');
        $review = $this->fresh($submitted->id);
        $this->workflow->prepareArtifacts($this->dean, $this->deanContext, $this->infPeriod->id, $review->id, $review->lock_version);
        $artifactService = app(ProposalArtifacts::class);
        $pair = $artifactService->verifiedPair($review, $this->infPeriod);
        $rows = DB::table('report_artifacts')->orderBy('format')->get()->keyBy('format');

        $this->assertSame(2, $rows->count());
        $this->assertSame(['READY', 'READY'], $rows->pluck('status')->all());
        $this->assertStringStartsWith('%PDF-', $pair['files']['PDF']);
        $this->assertStringStartsWith("PK\x03\x04", $pair['files']['DOCX']);
        $this->assertSame(hash('sha256', $pair['files']['PDF']), $rows['PDF']->sha256);
        $this->assertSame(hash('sha256', $pair['files']['DOCX']), $rows['DOCX']->sha256);
        $zip = new ZipArchive;
        $this->assertTrue($zip->open(Storage::disk('private')->path($rows['DOCX']->storage_key), ZipArchive::RDONLY));
        try {
            $xml = $zip->getFromName('word/document.xml');
            $this->assertStringContainsString('TOC ', $xml);
            $this->assertStringContainsString('Program Simulasi', $xml);
        } finally {
            $zip->close();
        }

        // Repeated preparation reuses the identical pair, without overwriting.
        $this->workflow->prepareArtifacts($this->dean, $this->deanContext, $this->infPeriod->id, $review->id, $review->lock_version);
        $this->assertSame([1, 1], DB::table('report_artifacts')->orderBy('format')->pluck('attempts')->all());
        $this->assertSame($pair['token'], $artifactService->verifiedPair($review, $this->infPeriod)['token']);

        $this->actingAs($this->dean)->withSession(['siprodi.assignment_id' => $this->deanContext]);
        $route = '/workspace/review/'.$this->infPeriod->id.'/'.$review->id;
        $this->get($route)->assertOk()->assertSee('Sahkan usulan sebagai baseline pilot');
        $this->get($route.'/artifacts/pdf')->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'attachment; filename="usulan-'.$review->document_id.'-v'.$review->version_no.'.pdf"')
            ->assertContent($pair['files']['PDF']);
        $other = $this->account(RoleCode::ProgramAdmin, $this->si, 'other-download');
        $this->actingAs($other)->withSession(['siprodi.assignment_id' => $this->assignment($other)->id]);
        $this->get($route.'/artifacts/pdf')->assertForbidden();
        $this->post($route.'/artifacts', ['lock_version' => $review->lock_version])->assertForbidden();

        // A READY row is not sufficient: require current pair and QA confirmation.
        foreach ([[str_repeat('0', 64), true], [$pair['token'], false]] as [$token, $confirmed]) {
            try {
                $this->workflow->review($this->dean, $this->deanContext, $this->infPeriod->id, $review->id, $review->lock_version, 'approve', 'Layak untuk pilot.', $token, $confirmed);
                $this->fail('Approval without matching QA was accepted.');
            } catch (ValidationException $exception) {
                $this->assertSame('IN_REVIEW', $this->fresh($review->id)->status);
            }
        }

        Storage::disk('private')->put($rows['PDF']->storage_key, str_repeat('x', $rows['PDF']->size_bytes));
        try {
            $this->workflow->review($this->dean, $this->deanContext, $this->infPeriod->id, $review->id, $review->lock_version, 'approve', 'Layak untuk pilot.', $pair['token'], true);
            $this->fail('Tampered file was approved.');
        } catch (ValidationException $exception) {
            $this->assertSame('IN_REVIEW', $this->fresh($review->id)->status);
        }

        Storage::disk('private')->put($rows['PDF']->storage_key, $pair['files']['PDF']);
        $this->actingAs($this->dean)->withSession(['siprodi.assignment_id' => $this->deanContext]);
        $this->post($route.'/decision', [
            'action' => 'approve', 'lock_version' => $review->lock_version,
            'note' => 'Layak untuk pilot.', 'artifact_token' => $pair['token'], 'qa_reviewed' => '1',
        ])->assertRedirect();
        $approved = $this->fresh($review->id);
        $document = DB::table('documents')->where('id', $review->document_id)->sole();

        $this->assertSame('APPROVED', $approved->status);
        $this->assertNotNull($approved->approved_at);
        $this->assertSame($review->id, $document->baseline_version_id);
        $this->assertSame($review->id, $document->active_version_id);
        $this->assertDatabaseHas('document_review_steps', ['document_version_id' => $review->id, 'status' => 'PASSED']);
        $this->assertDatabaseHas('notifications', ['recipient_user_id' => $this->head->id, 'type' => 'PROPOSAL_APPROVED']);
        $this->assertSame(1, DB::table('document_events')->where('event_type', 'APPROVED')->count());
        $this->assertSame($pair['token'], $artifactService->verifiedPair($approved, $this->infPeriod)['token']);
        $this->get($route.'/artifacts/docx')->assertOk()->assertContent($pair['files']['DOCX']);

        try {
            $this->workflow->review($this->dean, $this->deanContext, $this->infPeriod->id, $review->id, $review->lock_version, 'approve', 'Ulangi keputusan.', $pair['token'], true);
            $this->fail('Duplicate approval accepted.');
        } catch (ValidationException $exception) {
            $this->assertSame(1, DB::table('document_events')->where('event_type', 'APPROVED')->count());
        }

        $this->expectException(ValidationException::class);
        $this->plans->narrative($this->operator, $this->operatorContext, $this->infPeriod->id, $approved->id, $approved->lock_version, $this->narrative());
    }

    public function test_renderer_failure_records_failed_attempt_without_approval(): void
    {
        Storage::fake('private');
        $submitted = $this->submitted();
        $this->decision($submitted, 'start');
        $review = $this->fresh($submitted->id);
        config(['siprodi.renderer_python' => base_path('missing-renderer-for-test')]);

        try {
            $this->workflow->prepareArtifacts($this->dean, $this->deanContext, $this->infPeriod->id, $review->id, $review->lock_version);
            $this->fail('Missing renderer unexpectedly succeeded.');
        } catch (ValidationException $exception) {
            $this->assertSame(2, DB::table('report_artifacts')->where('status', 'FAILED')->count());
            $this->assertSame(0, DB::table('report_artifacts')->where('status', 'READY')->count());
            $this->assertSame('IN_REVIEW', $this->fresh($review->id)->status);
            $this->assertNull(DB::table('documents')->where('id', $review->document_id)->value('active_version_id'));
        }

        try {
            $this->workflow->prepareArtifacts($this->dean, $this->deanContext, $this->infPeriod->id, $review->id, $review->lock_version);
            $this->fail('Missing renderer unexpectedly succeeded on retry.');
        } catch (ValidationException $exception) {
            $this->assertSame([2, 2], DB::table('report_artifacts')->orderBy('format')->pluck('attempts')->all());
        }
    }

    public function test_prepare_requires_in_review_status_and_current_mandate(): void
    {
        $submitted = $this->submitted();

        try {
            $this->workflow->prepareArtifacts($this->dean, $this->deanContext, $this->infPeriod->id, $submitted->id, $submitted->lock_version);
            $this->fail('Render accepted before review.');
        } catch (ValidationException $exception) {
            $this->assertSame(0, DB::table('report_artifacts')->count());
        }

        $this->decision($submitted, 'start');
        $review = $this->fresh($submitted->id);
        $this->accounts->revoke($this->admin, $this->context, $this->deanContext);

        $this->expectException(AuthorizationException::class);
        $this->workflow->prepareArtifacts($this->dean, $this->deanContext, $this->infPeriod->id, $review->id, $review->lock_version);
    }

    public function test_addendum_authorization_revision_and_approval_preserve_baseline_and_archive(): void
    {
        $baseline = $this->approvedPlan(true);
        $original = app(ProposalSnapshot::class)->read($baseline, $this->infPeriod);
        $originalPair = app(ProposalArtifacts::class)->verifiedPair($baseline, $this->infPeriod);
        $sourceHash = DB::table('document_snapshots')->where('document_version_id', $baseline->id)->value('sha256');
        $addenda = app(ProposalAddendum::class);
        $requestId = $addenda->request($this->head, $this->headContext, $this->infPeriod->id, $baseline->id, $baseline->lock_version, 'Penyesuaian kegiatan semester.');
        $this->assertDatabaseHas('authorization_requests', ['id' => $requestId, 'status' => 'PENDING', 'document_version_id' => $baseline->id]);
        $this->assertDatabaseHas('notifications', ['recipient_user_id' => $this->dean->id, 'type' => 'PROPOSAL_ADDENDUM_REQUESTED']);

        $this->actingAs($this->dean)->withSession(['siprodi.assignment_id' => $this->deanContext]);
        $route = '/workspace/review/'.$this->infPeriod->id.'/'.$baseline->id;
        $this->get($route)->assertOk()->assertSee('Otorisasi pembuatan draft addendum');
        $this->post($route.'/addendum/'.$requestId, [
            'lock_version' => $baseline->lock_version, 'decision' => 'authorize', 'note' => 'Boleh menyiapkan perubahan.',
        ])->assertRedirect();

        $draft = DB::table('document_versions')->where('document_id', $baseline->document_id)->where('status', 'DRAFT')->sole();
        $this->assertSame('ADDENDUM', $draft->version_kind);
        $this->assertSame($requestId, $draft->addendum_request_id);
        $this->assertSame($baseline->id, $draft->parent_version_id);
        $this->assertDatabaseHas('authorization_requests', ['id' => $requestId, 'status' => 'CONSUMED']);
        $this->assertSame('APPROVED', $this->fresh($baseline->id)->status);
        $this->assertSame($baseline->id, DB::table('documents')->where('id', $baseline->document_id)->value('active_version_id'));
        $this->assertSame(2, DB::table('work_programs')->count());

        $view = $this->plans->preview($this->head, $this->headContext, $this->infPeriod);
        $this->assertSame([], $view['addendum']['changes']);
        $this->assertContains('Addendum belum memiliki perubahan substantif terhadap versi aktif.', $view['issues']);

        $first = $view['programs']->firstWhere('code', 'PK-01');
        $second = $view['programs']->firstWhere('code', 'PK-02');
        $pic = $first->pics->first()->user_id;
        $this->plans->removeProgram($this->operator, $this->operatorContext, $this->infPeriod->id, $draft->id, 0, $first->work_program_id, 'Kegiatan tidak lagi relevan.');
        $this->plans->saveProgram($this->operator, $this->operatorContext, $this->infPeriod->id, $draft->id, 1, $second->work_program_id, $this->program([
            ...$this->programDetails($pic), 'code' => 'PK-02', 'title' => 'Program Kedua Direvisi',
        ]));
        $this->plans->saveProgram($this->operator, $this->operatorContext, $this->infPeriod->id, $draft->id, 2, null, $this->program([
            ...$this->programDetails($pic), 'code' => 'PK-03', 'title' => 'Program Tambahan',
        ]));
        $view = $this->plans->preview($this->head, $this->headContext, $this->infPeriod);
        $this->assertSame([], $view['issues']);
        $this->assertSame(2, $view['addendum']['baseline_count']);
        $this->assertSame(2, $view['addendum']['proposed_count']);
        $this->assertSame(['REMOVED', 'MODIFIED', 'ADDED'], array_column($view['addendum']['changes'], 'type'));
        $this->assertSame('Kegiatan tidak lagi relevan.', $view['addendum']['changes'][0]['removal_reason']);
        $this->assertFalse($view['addendum']['changes'][2]['in_baseline']);
        $this->submit($this->fresh($draft->id));
        $this->decision($this->fresh($draft->id), 'revise', 'Periksa kembali rencana.');
        $old = $this->fresh($draft->id);
        $nextId = $this->workflow->revise($this->operator, $this->operatorContext, $this->infPeriod->id, $old->id, $old->lock_version);
        $next = $this->fresh($nextId);
        $this->assertSame($old->id, $next->parent_version_id);
        $this->assertSame($requestId, $next->addendum_request_id);
        $this->assertSame('ADDENDUM', $next->version_kind);
        $this->assertSame('APPROVED', $this->fresh($baseline->id)->status);

        $this->submit($next);
        $this->decision($this->fresh($next->id), 'start');
        $review = $this->fresh($next->id);
        $this->workflow->prepareArtifacts($this->dean, $this->deanContext, $this->infPeriod->id, $review->id, $review->lock_version);
        $pair = app(ProposalArtifacts::class)->verifiedPair($review, $this->infPeriod);
        $artifact = DB::table('report_artifacts')->where('snapshot_id', DB::table('document_snapshots')->where('document_version_id', $review->id)->value('id'))->where('format', 'DOCX')->sole();
        $zip = new ZipArchive;
        $this->assertTrue($zip->open(Storage::disk('private')->path($artifact->storage_key), ZipArchive::RDONLY));
        try {
            $xml = $zip->getFromName('word/document.xml');
            $this->assertStringContainsString('ADDENDUM', $xml);
            $this->assertStringContainsString('Kegiatan tidak lagi relevan.', $xml);
        } finally {
            $zip->close();
        }

        $this->workflow->review($this->dean, $this->deanContext, $this->infPeriod->id, $review->id, $review->lock_version, 'approve', 'Perubahan layak.', $pair['token'], true);
        $document = DB::table('documents')->find($baseline->document_id);
        $this->assertSame($baseline->id, $document->baseline_version_id);
        $this->assertSame($review->id, $document->active_version_id);
        $this->assertSame('SUPERSEDED', $this->fresh($baseline->id)->status);
        $this->assertSame('APPROVED', $this->fresh($review->id)->status);
        $this->assertSame(1, DB::table('document_versions')->where('document_id', $document->id)->where('status', 'APPROVED')->count());
        $this->assertSame($sourceHash, DB::table('document_snapshots')->where('document_version_id', $baseline->id)->value('sha256'));
        $this->assertSame($original, app(ProposalSnapshot::class)->read($this->fresh($baseline->id), $this->infPeriod));
        $this->assertSame($originalPair['token'], app(ProposalArtifacts::class)->verifiedPair($this->fresh($baseline->id), $this->infPeriod)['token']);
        $this->assertDatabaseHas('document_events', ['document_version_id' => $baseline->id, 'event_type' => 'SUPERSEDED']);
        $this->assertDatabaseHas('document_snapshots', ['document_version_id' => $review->id, 'baseline_version_id' => $baseline->id, 'plan_version_id' => $baseline->id]);
        $this->get($route.'/artifacts/pdf')->assertOk()->assertContent($originalPair['files']['PDF']);

        $execution = app(ProgramExecution::class);
        $monitor = $execution->overview($this->head, $this->headContext, $this->infPeriod);
        $this->assertSame(2, $monitor['summary']['baseline']);
        $this->assertSame(2, $monitor['summary']['active']);
        $this->assertSame(1, $monitor['summary']['removed']);
        $this->assertSame(1, $monitor['summary']['added']);
        $removed = $monitor['rows']->firstWhere('code', 'PK-01');
        $this->assertFalse($removed['active']);
        $this->assertFalse($removed['editable']);
    }

    public function test_addendum_request_rejects_wrong_actor_duplicate_and_self_authorization(): void
    {
        $baseline = $this->approvedPlan();
        $addenda = app(ProposalAddendum::class);
        try {
            $addenda->request($this->operator, $this->operatorContext, $this->infPeriod->id, $baseline->id, $baseline->lock_version, 'Bukan Kaprodi.');
            $this->fail('Admin Prodi requested addendum.');
        } catch (AuthorizationException $exception) {
            $this->assertSame(0, DB::table('authorization_requests')->where('request_type', 'ADDENDUM')->count());
        }

        $requestId = $addenda->request($this->head, $this->headContext, $this->infPeriod->id, $baseline->id, $baseline->lock_version, 'Perlu perubahan.');
        try {
            $addenda->request($this->head, $this->headContext, $this->infPeriod->id, $baseline->id, $baseline->lock_version, 'Permohonan ganda.');
            $this->fail('Duplicate addendum request.');
        } catch (ValidationException $exception) {
            $this->assertSame(1, DB::table('authorization_requests')->where('request_type', 'ADDENDUM')->count());
        }

        $mandate = $this->accounts->grant($this->admin, $this->context, $this->head->id, $this->faculty->id, RoleCode::Dean);
        try {
            $addenda->decide($this->head, $mandate->id, $this->infPeriod->id, $baseline->id, $baseline->lock_version, $requestId, true, 'Otorisasi sendiri.');
            $this->fail('Self authorization accepted.');
        } catch (AuthorizationException $exception) {
            $this->assertDatabaseHas('authorization_requests', ['id' => $requestId, 'status' => 'PENDING']);
        }

        $other = $this->account(RoleCode::HeadOfProgram, $this->si, 'other-addendum');
        $this->expectException(AuthorizationException::class);
        $addenda->request($other, $this->assignment($other)->id, $this->infPeriod->id, $baseline->id, $baseline->lock_version, 'Di luar cakupan.');
    }

    public function test_rejected_authorization_creates_no_draft_and_can_request_again(): void
    {
        $baseline = $this->approvedPlan();
        $addenda = app(ProposalAddendum::class);
        $id = $addenda->request($this->head, $this->headContext, $this->infPeriod->id, $baseline->id, $baseline->lock_version, 'Perubahan pertama.');
        $this->assertNull($addenda->decide($this->dean, $this->deanContext, $this->infPeriod->id, $baseline->id, $baseline->lock_version, $id, false, 'Belum cukup alasan.'));
        $this->assertDatabaseHas('authorization_requests', ['id' => $id, 'status' => 'REJECTED']);
        $this->assertSame(1, DB::table('document_versions')->count());
        $this->assertSame('APPROVED', $this->fresh($baseline->id)->status);
        $next = $addenda->request($this->head, $this->headContext, $this->infPeriod->id, $baseline->id, $baseline->lock_version, 'Alasan diperbarui.');
        $this->assertNotSame($id, $next);
        $this->expectException(ValidationException::class);
        $addenda->decide($this->dean, $this->deanContext, $this->infPeriod->id, $baseline->id, $baseline->lock_version, $id, true, 'Keputusan ulang.');
    }

    public function test_addendum_requires_substantive_change_and_reason_for_removal(): void
    {
        $baseline = $this->approvedPlan();
        $draft = $this->authorizedAddendum($baseline);

        try {
            $this->submit($draft);
            $this->fail('Unchanged addendum submitted.');
        } catch (ValidationException $exception) {
            $this->assertSame('DRAFT', $this->fresh($draft->id)->status);
        }

        $program = DB::table('work_programs')->sole();
        try {
            $this->plans->removeProgram($this->operator, $this->operatorContext, $this->infPeriod->id, $draft->id, 0, $program->id);
            $this->fail('Removal without reason accepted.');
        } catch (ValidationException $exception) {
            $this->assertDatabaseHas('work_program_versions', ['document_version_id' => $draft->id, 'disposition' => 'INCLUDED']);
        }

        $this->expectException(ValidationException::class);
        app(ProposalAddendum::class)->request($this->head, $this->headContext, $this->infPeriod->id, $baseline->id, $baseline->lock_version, 'Masih ada draft.');
    }

    public function test_rejected_addendum_keeps_old_active_and_next_request_uses_new_version_number(): void
    {
        $baseline = $this->approvedPlan();
        $draft = $this->authorizedAddendum($baseline);
        $this->plans->narrative($this->operator, $this->operatorContext, $this->infPeriod->id, $draft->id, 0, [...$this->narrative(), 'closing' => 'Penutup perubahan.']);
        $this->submit($this->fresh($draft->id));
        $this->decision($this->fresh($draft->id), 'start');
        $this->decision($this->fresh($draft->id), 'reject', 'Perubahan belum layak.');
        $this->assertSame('APPROVED', $this->fresh($baseline->id)->status);
        $this->assertSame($baseline->id, DB::table('documents')->where('id', $baseline->document_id)->value('active_version_id'));

        $next = $this->authorizedAddendum($baseline);
        $this->assertSame($draft->version_no + 1, $next->version_no);
        $this->assertSame($baseline->id, $next->parent_version_id);
        $this->assertNotSame($draft->addendum_request_id, $next->addendum_request_id);
    }

    private function programDetails(int $pic): array
    {
        return [
            'schedules' => [['start_date' => '2026-09-01', 'end_date' => '2026-09-02']],
            'targets' => [['label' => 'Dokumen', 'target_value' => '2', 'unit' => 'dokumen']],
            'pics' => [['user_id' => $pic, 'unit_period_id' => $this->infPeriod->id, 'responsibility' => 'Koordinasi']],
        ];
    }

    private function approvedPlan(bool $second = false): stdClass
    {
        Storage::fake('private');
        $this->configure();
        $draft = $this->completeDraft();

        if ($second) {
            $pic = DB::table('program_pic_assignments')->sole()->user_id;
            $this->plans->saveProgram($this->operator, $this->operatorContext, $this->infPeriod->id, $draft->id, $draft->lock_version, null, $this->program([
                ...$this->programDetails($pic), 'code' => 'PK-02', 'title' => 'Program Kedua',
            ]));
            $draft = $this->fresh($draft->id);
        }

        $this->submit($draft);
        $this->decision($this->fresh($draft->id), 'start');
        $review = $this->fresh($draft->id);
        $this->workflow->prepareArtifacts($this->dean, $this->deanContext, $this->infPeriod->id, $review->id, $review->lock_version);
        $pair = app(ProposalArtifacts::class)->verifiedPair($review, $this->infPeriod);
        $this->workflow->review($this->dean, $this->deanContext, $this->infPeriod->id, $review->id, $review->lock_version, 'approve', 'Baseline pilot layak.', $pair['token'], true);

        return $this->fresh($review->id);
    }

    private function authorizedAddendum(stdClass $source): stdClass
    {
        $addenda = app(ProposalAddendum::class);
        $id = $addenda->request($this->head, $this->headContext, $this->infPeriod->id, $source->id, $source->lock_version, 'Perlu perubahan rencana.');
        $next = $addenda->decide($this->dean, $this->deanContext, $this->infPeriod->id, $source->id, $source->lock_version, $id, true, 'Boleh menyiapkan perubahan.');

        return $this->fresh($next);
    }

    public function test_realization_append_only_progress_and_postponement(): void
    {
        $this->approvedPlan();
        $execution = app(ProgramExecution::class);
        $view = $execution->overview($this->operator, $this->operatorContext, $this->infPeriod);
        $row = $view['rows']->sole();
        $this->assertSame('NOT_STARTED', $row['status']);
        $this->assertSame(1, $view['summary']['baseline']);
        $this->assertSame(0.0, $view['summary']['baseline_completion']);
        $this->assertSame(0, DB::table('program_realizations')->count());

        $id = $execution->record($this->operator, $this->operatorContext, $this->infPeriod->id, $row['program_id'], $row['program_version_id'], 0,
            $this->actual(['progress' => '20.50']));
        $execution->record($this->operator, $this->operatorContext, $this->infPeriod->id, $row['program_id'], $row['program_version_id'], 1,
            $this->actual(['action' => 'postpone', 'actual_date' => '2026-09-02', 'progress' => '20.50',
                'reason' => 'Penjadwalan ulang.', 'follow_up' => 'Koordinasi kembali.', 'resume_on' => '2026-09-03']));
        $execution->record($this->operator, $this->operatorContext, $this->infPeriod->id, $row['program_id'], $row['program_version_id'], 2,
            $this->actual(['action' => 'resume', 'actual_date' => '2026-09-03', 'progress' => '100.00', 'output' => 'Luaran tersedia.']));

        $detail = $execution->detail($this->head, $this->headContext, $this->infPeriod, $row['program_id']);
        $this->assertSame('IN_PROGRESS', $detail['row']['status']);
        $this->assertSame('100.00', $detail['row']['progress']);
        $this->assertSame(3, $detail['history']->count());
        $this->assertSame('20.50', DB::table('program_realizations')->find($id)->progress);
        $this->assertDatabaseHas('program_realizations', ['sequence_no' => 2, 'status' => 'POSTPONED', 'resume_on' => '2026-09-03']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'program.realization_recorded', 'object_id' => $id]);
        $this->assertSame(0, $execution->overview($this->head, $this->headContext, $this->infPeriod)['summary']['completed_baseline']);
        $this->actingAs($this->operator)->withSession(['siprodi.assignment_id' => $this->operatorContext]);
        $this->get('/workspace/execution/'.$this->infPeriod->id.'/'.$row['program_id'])->assertOk()->assertSee('Riwayat realisasi')->assertSee('100.00%');
    }

    public function test_realization_denies_draft_unassigned_pic_and_other_unit(): void
    {
        $draft = $this->completeDraft();
        $program = DB::table('work_program_versions')->where('document_version_id', $draft->id)->sole();
        $execution = app(ProgramExecution::class);

        try {
            $execution->record($this->operator, $this->operatorContext, $this->infPeriod->id, $program->work_program_id, $program->id, 0, $this->actual());
            $this->fail('Draft program became executable.');
        } catch (ValidationException $exception) {
            $this->assertSame(0, DB::table('program_realizations')->count());
        }

        Storage::fake('private');
        $this->configure();
        $this->submit($draft);
        $this->decision($this->fresh($draft->id), 'start');
        $review = $this->fresh($draft->id);
        $this->workflow->prepareArtifacts($this->dean, $this->deanContext, $this->infPeriod->id, $review->id, $review->lock_version);
        $pair = app(ProposalArtifacts::class)->verifiedPair($review, $this->infPeriod);
        $this->workflow->review($this->dean, $this->deanContext, $this->infPeriod->id, $review->id, $review->lock_version, 'approve', 'Layak untuk pilot.', $pair['token'], true);

        $assigned = User::query()->findOrFail(DB::table('program_pic_assignments')->where('program_version_id', $program->id)->sole()->user_id);
        $unassigned = $this->account(RoleCode::Pic, $this->inf, 'unassigned-pic');
        $other = $this->account(RoleCode::ProgramAdmin, $this->si, 'other-execution');
        $this->assertNull($execution->overview($assigned, $this->assignment($assigned)->id, $this->infPeriod)['summary']);
        $this->assertCount(1, $execution->overview($assigned, $this->assignment($assigned)->id, $this->infPeriod)['rows']);
        $this->assertCount(0, $execution->overview($unassigned, $this->assignment($unassigned)->id, $this->infPeriod)['rows']);

        foreach ([$unassigned, $other, $this->dean, $this->admin] as $actor) {
            try {
                $execution->record($actor, $this->assignment($actor)->id, $this->infPeriod->id, $program->work_program_id, $program->id, 0, $this->actual());
                $this->fail('Unauthorized actor wrote execution.');
            } catch (AuthorizationException $exception) {
                $this->assertSame(0, DB::table('program_realizations')->count());
            }
        }

        $execution->record($assigned, $this->assignment($assigned)->id, $this->infPeriod->id, $program->work_program_id, $program->id, 0, $this->actual());
        $this->assertDatabaseHas('program_realizations', ['created_by' => $assigned->id, 'actor_assignment_id' => $this->assignment($assigned)->id]);
        $this->actingAs($unassigned)->withSession(['siprodi.assignment_id' => $this->assignment($unassigned)->id]);
        $this->get('/workspace/execution/'.$this->infPeriod->id.'/'.$program->work_program_id)->assertForbidden();
        $this->accounts->revoke($this->admin, $this->context, $this->assignment($assigned)->id);

        $this->expectException(AuthorizationException::class);
        $execution->record($assigned, $this->assignment($assigned)->id, $this->infPeriod->id, $program->work_program_id, $program->id, 1, $this->actual(['action' => 'update']));
    }

    public function test_realization_invalid_transitions_stale_version_and_progress_fail_closed(): void
    {
        $this->approvedPlan();
        $this->travelTo(CarbonImmutable::parse('2026-12-23 12:00:00', 'UTC'));
        $execution = app(ProgramExecution::class);
        $row = $execution->overview($this->operator, $this->operatorContext, $this->infPeriod)['rows']->sole();

        foreach ([
            [$row['program_version_id'], 0, ['action' => 'complete', 'progress' => '100']],
            [$row['program_version_id'], 0, ['action' => 'cancel']],
            [$row['program_version_id'], 0, ['progress' => '101']],
            [$row['program_version_id'], 0, ['actual_date' => '2026-01-01']],
            [$row['program_version_id'], 0, ['actual_date' => '2027-01-30']],
            [$row['program_version_id'] + 1, 0, []],
            [$row['program_version_id'], 1, []],
            [$row['program_version_id'], 0, ['action' => 'postpone', 'progress' => '0']],
        ] as [$version, $sequence, $override]) {
            try {
                $execution->record($this->operator, $this->operatorContext, $this->infPeriod->id, $row['program_id'], $version, $sequence, $this->actual($override));
                $this->fail('Invalid execution accepted.');
            } catch (ValidationException $exception) {
                $this->assertSame(0, DB::table('program_realizations')->count());
            }
        }

        $execution->record($this->operator, $this->operatorContext, $this->infPeriod->id, $row['program_id'], $row['program_version_id'], 0, $this->actual(['progress' => '45']));

        foreach ([
            [0, ['action' => 'update', 'progress' => '60']],
            [1, ['action' => 'update', 'progress' => '40']],
            [1, ['action' => 'postpone', 'progress' => '50', 'reason' => 'Tunda.', 'follow_up' => 'Koordinasi.', 'resume_on' => '2026-09-04']],
        ] as [$sequence, $override]) {
            try {
                $execution->record($this->operator, $this->operatorContext, $this->infPeriod->id, $row['program_id'], $row['program_version_id'], $sequence, $this->actual($override));
                $this->fail('Stale or inconsistent progress accepted.');
            } catch (ValidationException $exception) {
                $this->assertSame(1, DB::table('program_realizations')->count());
            }
        }
    }

    public function test_pending_addendum_and_lpj_identity_block_execution(): void
    {
        $baseline = $this->approvedPlan();
        $execution = app(ProgramExecution::class);
        $row = $execution->overview($this->operator, $this->operatorContext, $this->infPeriod)['rows']->sole();
        $addenda = app(ProposalAddendum::class);
        $requestId = $addenda->request($this->head, $this->headContext, $this->infPeriod->id, $baseline->id, $baseline->lock_version, 'Rencana berubah.');

        try {
            $execution->record($this->operator, $this->operatorContext, $this->infPeriod->id, $row['program_id'], $row['program_version_id'], 0, $this->actual());
            $this->fail('Execution accepted during pending addendum.');
        } catch (ValidationException $exception) {
            $this->assertSame(0, DB::table('program_realizations')->count());
        }

        $addenda->decide($this->dean, $this->deanContext, $this->infPeriod->id, $baseline->id, $baseline->lock_version, $requestId, false, 'Tidak diperlukan.');
        DB::table('documents')->insert(['unit_period_id' => $this->infPeriod->id, 'document_type' => 'LPJ']);

        $this->expectException(ValidationException::class);
        $execution->record($this->operator, $this->operatorContext, $this->infPeriod->id, $row['program_id'], $row['program_version_id'], 0, $this->actual());
    }

    public function test_existing_realization_blocks_same_scope_addendum(): void
    {
        $baseline = $this->approvedPlan();
        $execution = app(ProgramExecution::class);
        $row = $execution->overview($this->head, $this->headContext, $this->infPeriod)['rows']->sole();
        $execution->record($this->head, $this->headContext, $this->infPeriod->id, $row['program_id'], $row['program_version_id'], 0, $this->actual());

        $this->expectException(ValidationException::class);
        app(ProposalAddendum::class)->request($this->head, $this->headContext, $this->infPeriod->id, $baseline->id, $baseline->lock_version, 'Perubahan setelah realisasi.');
    }

    public function test_authorized_correction_cancellation_and_reactivation_preserve_history_and_baseline(): void
    {
        $this->approvedPlan();
        $execution = app(ProgramExecution::class);
        $changes = app(RealizationAuthorization::class);
        $row = $execution->overview($this->head, $this->headContext, $this->infPeriod)['rows']->sole();
        $programId = $row['program_id'];
        $versionId = $row['program_version_id'];
        $unitId = $this->infPeriod->id;
        $original = $execution->record($this->operator, $this->operatorContext, $unitId, $programId, $versionId, 0,
            $this->actual(['progress' => '60', 'output' => 'Luaran awal.']));

        $correction = $changes->request($this->head, $this->headContext, $unitId, $programId, $versionId, 1, 'CORRECT', 'Progres awal salah dicatat.', [
            'progress' => '40.25', 'result' => 'Catatan terkoreksi.', 'output' => 'Luaran terkoreksi.',
        ]);
        $this->assertDatabaseHas('authorization_requests', ['id' => $correction, 'status' => 'PENDING', 'realization_source_sequence' => 1]);
        $this->assertSame('60.00', DB::table('program_realizations')->find($original)->progress);
        $this->assertTrue($execution->overview($this->head, $this->headContext, $this->infPeriod)['rows']->sole()['pending_change']);

        $this->actingAs($this->dean)->withSession(['siprodi.assignment_id' => $this->deanContext]);
        $route = '/workspace/execution/'.$unitId.'/'.$programId;
        $this->get($route)->assertOk()->assertSee('Catatan terkoreksi.')->assertSee('Otorisasi dan catat perubahan aktual');
        $this->post($route.'/changes/'.$correction, ['decision' => 'authorize', 'note' => 'Koreksi telah diperiksa.'])->assertRedirect();
        $this->assertDatabaseHas('program_realizations', ['sequence_no' => 2, 'progress' => '40.25', 'status' => 'IN_PROGRESS', 'authorization_request_id' => $correction]);
        $this->assertDatabaseHas('authorization_requests', ['id' => $correction, 'status' => 'CONSUMED']);

        $cancel = $changes->request($this->head, $this->headContext, $unitId, $programId, $versionId, 2, 'CANCEL', 'Kegiatan tidak dapat dilanjutkan.', ['actual_date' => '2026-09-02']);
        $changes->decide($this->dean, $this->deanContext, $unitId, $programId, $cancel, true, 'Pembatalan diotorisasi.');
        $view = $execution->overview($this->head, $this->headContext, $this->infPeriod);
        $this->assertSame('CANCELLED', $view['rows']->sole()['status']);
        $this->assertSame('40.25', $view['rows']->sole()['progress']);
        $this->assertSame(1, $view['summary']['baseline']);
        $this->assertSame(1, $view['summary']['active']);
        $this->assertSame(1, $view['summary']['status_counts']['CANCELLED']);
        $this->assertSame(0, $view['summary']['completed_baseline']);

        $reactivate = $changes->request($this->head, $this->headContext, $unitId, $programId, $versionId, 3, 'REACTIVATE', 'Kegiatan dapat dijadwalkan ulang.', ['actual_date' => '2026-09-03']);
        $changes->decide($this->dean, $this->deanContext, $unitId, $programId, $reactivate, true, 'Pengaktifan kembali diotorisasi.');
        $this->assertDatabaseHas('program_realizations', ['sequence_no' => 4, 'status' => 'NOT_STARTED', 'progress' => '0.00', 'authorization_request_id' => $reactivate]);
        $execution->record($this->operator, $this->operatorContext, $unitId, $programId, $versionId, 4, $this->actual(['actual_date' => '2026-09-04']));
        $this->assertSame(5, DB::table('program_realizations')->count());
        $this->assertSame('60.00', DB::table('program_realizations')->find($original)->progress);
        $this->assertSame(3, DB::table('authorization_requests')->where('status', 'CONSUMED')->whereIn('request_type', ['CANCEL_PROGRAM', 'CORRECT_REALIZATION'])->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'program.correct_authorized', 'unit_period_id' => $unitId]);
    }

    public function test_pending_change_freezes_only_target_and_rejection_releases_it(): void
    {
        $baseline = $this->approvedPlan(true);
        $execution = app(ProgramExecution::class);
        $changes = app(RealizationAuthorization::class);
        $rows = $execution->overview($this->head, $this->headContext, $this->infPeriod)['rows'];
        $first = $rows->firstWhere('code', 'PK-01');
        $second = $rows->firstWhere('code', 'PK-02');
        $unitId = $this->infPeriod->id;

        $id = $changes->request($this->head, $this->headContext, $unitId, $first['program_id'], $first['program_version_id'], 0, 'CANCEL', 'Perlu pembatalan.', ['actual_date' => '2026-09-01']);

        foreach (['record', 'duplicate', 'addendum'] as $attempt) {
            try {
                match ($attempt) {
                    'record' => $execution->record($this->operator, $this->operatorContext, $unitId, $first['program_id'], $first['program_version_id'], 0, $this->actual()),
                    'duplicate' => $changes->request($this->head, $this->headContext, $unitId, $first['program_id'], $first['program_version_id'], 0, 'CANCEL', 'Permohonan duplikat.', ['actual_date' => '2026-09-01']),
                    'addendum' => app(ProposalAddendum::class)->request($this->head, $this->headContext, $unitId, $baseline->id, $baseline->lock_version, 'Perubahan rencana.'),
                };
                $this->fail('Conflicting operation accepted.');
            } catch (ValidationException $exception) {
                $this->assertSame(0, DB::table('program_realizations')->count());
            }
        }

        $execution->record($this->operator, $this->operatorContext, $unitId, $second['program_id'], $second['program_version_id'], 0, $this->actual());
        $changes->decide($this->dean, $this->deanContext, $unitId, $first['program_id'], $id, false, 'Kegiatan tetap dilaksanakan.');
        $this->assertDatabaseHas('authorization_requests', ['id' => $id, 'status' => 'REJECTED']);
        $this->assertSame(1, DB::table('program_realizations')->count());
        $execution->record($this->operator, $this->operatorContext, $unitId, $first['program_id'], $first['program_version_id'], 0, $this->actual());
        $this->assertSame(2, DB::table('program_realizations')->count());
        $this->expectException(ValidationException::class);
        $changes->decide($this->dean, $this->deanContext, $unitId, $first['program_id'], $id, true, 'Keputusan ulang.');
    }

    public function test_realization_change_denies_unauthorized_and_self_decisions(): void
    {
        $this->approvedPlan();
        $execution = app(ProgramExecution::class);
        $changes = app(RealizationAuthorization::class);
        $row = $execution->overview($this->head, $this->headContext, $this->infPeriod)['rows']->sole();
        $unitId = $this->infPeriod->id;
        $program = $row['program_id'];
        $version = $row['program_version_id'];

        try {
            $changes->request($this->operator, $this->operatorContext, $unitId, $program, $version, 0, 'CANCEL', 'Tidak punya mandat.', ['actual_date' => '2026-09-01']);
            $this->fail('Operator requested change.');
        } catch (AuthorizationException $exception) {
            $this->assertSame(0, DB::table('authorization_requests')->where('request_type', 'CANCEL_PROGRAM')->count());
        }

        $id = $changes->request($this->head, $this->headContext, $unitId, $program, $version, 0, 'CANCEL', 'Perlu pembatalan.', ['actual_date' => '2026-09-01']);
        $mandate = $this->accounts->grant($this->admin, $this->context, $this->head->id, $this->faculty->id, RoleCode::Dean);
        $other = $this->account(RoleCode::HeadOfProgram, $this->si, 'other-cancel');
        foreach ([[$this->head, $mandate->id], [$other, $this->assignment($other)->id], [$this->admin, $this->context]] as [$actor, $context]) {
            try {
                $changes->decide($actor, $context, $unitId, $program, $id, true, 'Tidak sah.');
                $this->fail('Unauthorized decision accepted.');
            } catch (AuthorizationException $exception) {
                $this->assertSame(0, DB::table('program_realizations')->count());
            }
        }

        $this->accounts->revoke($this->admin, $this->context, $this->headContext);
        try {
            $changes->decide($this->dean, $this->deanContext, $unitId, $program, $id, true, 'Mandat pemohon dicabut.');
            $this->fail('Revoked requester authorization consumed.');
        } catch (ValidationException $exception) {
            $this->assertDatabaseHas('authorization_requests', ['id' => $id, 'status' => 'PENDING']);
        }

        $changes->decide($this->dean, $this->deanContext, $unitId, $program, $id, false, 'Mandat pemohon tidak berlaku.');
        $this->assertDatabaseHas('authorization_requests', ['id' => $id, 'status' => 'REJECTED']);
    }

    public function test_change_rejects_invalid_states_stale_sequences_and_lpj_freeze(): void
    {
        $this->approvedPlan();
        $execution = app(ProgramExecution::class);
        $changes = app(RealizationAuthorization::class);
        $row = $execution->overview($this->head, $this->headContext, $this->infPeriod)['rows']->sole();
        $unitId = $this->infPeriod->id;
        $program = $row['program_id'];
        $version = $row['program_version_id'];

        foreach ([
            ['REACTIVATE', $version, 0, ['actual_date' => '2026-09-01']],
            ['CORRECT', $version, 0, ['progress' => '15']],
            ['CANCEL', $version, 0, ['actual_date' => '2026-01-01']],
            ['CANCEL', $version + 1, 0, ['actual_date' => '2026-09-01']],
            ['CANCEL', $version, 1, ['actual_date' => '2026-09-01']],
        ] as [$action, $target, $sequence, $input]) {
            try {
                $changes->request($this->head, $this->headContext, $unitId, $program, $target, $sequence, $action, 'Perubahan simulasi.', $input);
                $this->fail('Invalid change accepted.');
            } catch (ValidationException $exception) {
                $this->assertSame(0, DB::table('authorization_requests')->whereIn('request_type', ['CANCEL_PROGRAM', 'CORRECT_REALIZATION'])->count());
            }
        }

        $id = $changes->request($this->head, $this->headContext, $unitId, $program, $version, 0, 'CANCEL', 'Perlu perubahan.', ['actual_date' => '2026-09-01']);
        DB::table('documents')->insert(['unit_period_id' => $unitId, 'document_type' => 'LPJ']);
        try {
            $changes->decide($this->dean, $this->deanContext, $unitId, $program, $id, true, 'Tidak boleh setelah LPJ.');
            $this->fail('LPJ freeze bypassed.');
        } catch (ValidationException $exception) {
            $this->assertSame(0, DB::table('program_realizations')->count());
            $this->assertDatabaseHas('authorization_requests', ['id' => $id, 'status' => 'PENDING']);
        }
    }

    private function actual(array $override = []): array
    {
        return array_replace([
            'action' => 'start', 'actual_date' => '2026-09-01', 'progress' => '10',
            'result' => 'Catatan aktual simulasi.',
        ], $override);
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
