<?php

namespace Tests\Feature;

use App\Enums\RoleCode;
use App\Enums\UnitType;
use App\Models\AcademicPeriod;
use App\Models\OrganizationalUnit;
use App\Models\UnitPeriod;
use App\Models\User;
use App\Models\UserRoleAssignment;
use App\Services\Academic\AcademicAdministration;
use App\Services\Access\AccessAdministration;
use App\Services\Organization\OrganizationService;
use App\Services\Periods\PeriodAdministration;
use App\Services\Planning\PlanningCatalog;
use App\Services\Planning\PlanningService;
use Database\Seeders\AccessCatalogSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use stdClass;
use Tests\TestCase;

class PlanningTest extends TestCase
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
    }

    protected function tearDown(): void
    {
        $this->travelBack();

        if (DB::transactionLevel() > 0) {
            DB::rollBack(0);
        }

        parent::tearDown();
    }

    public function test_catalog_is_idempotent_and_inherited(): void
    {
        $this->initialize();
        $this->initialize();

        $this->assertSame(11, DB::table('program_categories')->count());
        $this->assertSame(1, DB::table('report_templates')->count());
        $this->assertSame(1, DB::table('report_template_versions')->count());
        $this->assertSame($this->catalog->categories($this->infPeriod)->pluck('id')->all(), $this->catalog->categories($this->siPeriod)->pluck('id')->all());
        $this->assertSame('B04', $this->catalog->categories($this->infPeriod)->firstWhere('code', 'B04')->code);
        $this->assertSame(hash_file('sha256', base_path('resources/planning/proposal-v1.json')), $this->catalog->template($this->infPeriod)->sha256);
    }

    public function test_catalog_cannot_be_initialized_by_program_operator(): void
    {
        $this->expectException(AuthorizationException::class);
        $this->catalog->initialize($this->operator, $this->operatorContext, $this->unit($this->period, $this->root)->id);
    }

    public function test_draft_requires_catalog_and_is_unique_per_unit_period(): void
    {
        try {
            $this->draft();
            $this->fail('Draft created without catalog.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('catalog', $exception->errors());
        }

        $this->initialize();
        $draft = $this->draft();
        $this->assertSame($draft->id, $this->draft()->id);
        $this->assertSame(1, DB::table('documents')->count());
        $this->assertSame(1, DB::table('document_versions')->count());
        $document = DB::table('documents')->sole();
        $this->assertSame('PROPOSAL', $document->document_type);
        $this->assertNull($document->baseline_version_id);
        $this->assertNull($document->active_version_id);
        $this->assertSame('DRAFT', $draft->status);
        $this->assertSame(1, $draft->version_no);
        $this->assertNotNull($draft->template_version_id);
    }

    public function test_draft_cannot_be_created_for_another_program(): void
    {
        $this->initialize();

        $this->expectException(AuthorizationException::class);
        $this->plans->createDraft($this->operator, $this->operatorContext, $this->siPeriod->id);
    }

    public function test_super_admin_catalog_grant_is_not_business_edit_grant(): void
    {
        $this->initialize();

        $this->expectException(AuthorizationException::class);
        $this->plans->createDraft($this->admin, $this->context, $this->infPeriod->id);
    }

    public function test_narrative_and_program_preview_preserve_draft_identity(): void
    {
        $this->initialize();
        $draft = $this->draft();
        $this->plans->narrative($this->operator, $this->operatorContext, $this->infPeriod->id, $draft->id, 0, $this->narrative());
        $pic = $this->account(RoleCode::Pic, $this->inf, 'planning-pic');
        $data = $this->program([
            'schedules' => [
                ['start_date' => '2026-08-20', 'end_date' => '2026-08-20'],
                ['start_date' => '2026-09-01', 'end_date' => '2026-09-02'],
            ],
            'targets' => [
                ['label' => 'Dokumen', 'target_value' => '0', 'unit' => 'dokumen'],
                ['label' => 'Luaran mutu', 'target_text' => 'Dokumen telah ditinjau'],
            ],
            'pics' => [['user_id' => $pic->id, 'unit_period_id' => $this->infPeriod->id, 'responsibility' => 'Koordinasi']],
        ]);
        $id = $this->plans->saveProgram($this->operator, $this->operatorContext, $this->infPeriod->id, $draft->id, 1, null, $data);
        $view = $this->plans->preview($this->operator, $this->operatorContext, $this->infPeriod);

        $this->assertSame($id, $view['programs']->sole()->work_program_id);
        $this->assertSame('0.0000', $view['programs']->sole()->targets->first()->target_value);
        $this->assertSame(2, $view['programs']->sole()->schedules->count());
        $this->assertSame([], $view['issues']);
        $this->assertSame(2, $view['version']->lock_version);
        $this->assertDatabaseHas('audit_logs', ['action' => 'plan.program_saved', 'unit_period_id' => $this->infPeriod->id]);
        $this->actingAs($this->operator)->withSession(['siprodi.assignment_id' => $this->operatorContext])
            ->get('/workspace/planning/'.$this->infPeriod->id.'/preview')->assertOk()->assertSee('Program Simulasi')->assertSee('BUKAN DOKUMEN RESMI');
    }

    public function test_draft_edits_require_current_lock_version(): void
    {
        $this->initialize();
        $draft = $this->draft();
        $this->plans->narrative($this->operator, $this->operatorContext, $this->infPeriod->id, $draft->id, 0, $this->narrative());

        $this->expectException(ValidationException::class);
        $this->plans->saveProgram($this->operator, $this->operatorContext, $this->infPeriod->id, $draft->id, 0, null, $this->program());
    }

    public function test_out_of_period_schedule_and_invalid_targets_are_rejected(): void
    {
        $this->initialize();
        $draft = $this->draft();

        foreach ([
            ['schedules' => [['start_date' => '2026-01-01', 'end_date' => '2026-01-02']]],
            ['schedules' => [['start_date' => '2026-09-03', 'end_date' => '2026-09-02']]],
            ['targets' => [['label' => 'Jumlah', 'target_value' => '2']]],
            ['targets' => [['label' => 'Jumlah', 'target_value' => '2', 'unit' => 'orang', 'target_text' => 'Narasi']]],
        ] as $override) {
            try {
                $this->plans->saveProgram($this->operator, $this->operatorContext, $this->infPeriod->id, $draft->id, 0, null, $this->program($override));
                $this->fail('Invalid plan accepted.');
            } catch (ValidationException $exception) {
                $this->assertNotEmpty($exception->errors());
            }
        }

        $this->assertSame(0, DB::table('work_programs')->count());
    }

    public function test_foreign_category_and_duplicate_program_code_are_rejected(): void
    {
        $this->initialize();
        $draft = $this->draft();
        $foreign = DB::table('program_categories')->insertGetId([
            'unit_id' => $this->si->id, 'code' => 'B01', 'name' => 'Override tidak sah', 'version_no' => 1,
        ]);

        try {
            $this->plans->saveProgram($this->operator, $this->operatorContext, $this->infPeriod->id, $draft->id, 0, null, $this->program(['category_id' => $foreign]));
            $this->fail('Foreign category accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('category_id', $exception->errors());
        }

        $this->plans->saveProgram($this->operator, $this->operatorContext, $this->infPeriod->id, $draft->id, 0, null, $this->program());
        $this->expectException(ValidationException::class);
        $this->plans->saveProgram($this->operator, $this->operatorContext, $this->infPeriod->id, $draft->id, 1, null, $this->program());
    }

    public function test_removal_retains_program_and_restore_does_not_duplicate_identity(): void
    {
        $this->initialize();
        $draft = $this->draft();
        $program = $this->plans->saveProgram($this->operator, $this->operatorContext, $this->infPeriod->id, $draft->id, 0, null, $this->program());
        $this->plans->removeProgram($this->operator, $this->operatorContext, $this->infPeriod->id, $draft->id, 1, $program);
        $this->assertDatabaseHas('work_program_versions', ['work_program_id' => $program, 'disposition' => 'REMOVED']);
        $this->assertSame($program, $this->plans->saveProgram($this->operator, $this->operatorContext, $this->infPeriod->id, $draft->id, 2, $program, $this->program(['title' => 'Program Revisi Uji'])));
        $this->assertSame(1, DB::table('work_programs')->count());
        $this->assertDatabaseHas('work_program_versions', ['work_program_id' => $program, 'disposition' => 'INCLUDED', 'title' => 'Program Revisi Uji']);
    }

    public function test_submitted_version_is_not_editable_and_cannot_be_recreated(): void
    {
        $this->initialize();
        $draft = $this->draft();
        DB::table('document_versions')->where('id', $draft->id)->update(['status' => 'SUBMITTED']);

        try {
            $this->plans->narrative($this->operator, $this->operatorContext, $this->infPeriod->id, $draft->id, 0, $this->narrative());
            $this->fail('Submitted content modified.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('version', $exception->errors());
        }

        $this->expectException(ValidationException::class);
        $this->draft();
    }

    public function test_dean_reads_program_proposal_but_cannot_edit_child(): void
    {
        $this->initialize();
        $draft = $this->draft();
        $dean = $this->account(RoleCode::Dean, $this->faculty, 'planning-dean');
        $context = $this->assignment($dean)->id;
        $this->assertSame($draft->id, $this->plans->preview($dean, $context, $this->infPeriod)['version']->id);

        $this->expectException(AuthorizationException::class);
        $this->plans->narrative($dean, $context, $this->infPeriod->id, $draft->id, 0, $this->narrative());
    }

    public function test_faculty_owned_shared_activity_has_one_identity_and_two_participants(): void
    {
        $this->initialize();
        $faculty = $this->account(RoleCode::FacultyAdmin, $this->faculty, 'planning-faculty');
        $ctx = $this->assignment($faculty)->id;
        $owner = $this->unit($this->period, $this->faculty);
        $draft = $this->plans->createDraft($faculty, $ctx, $owner->id);
        $pic = $this->account(RoleCode::Pic, $this->faculty, 'faculty-pic');
        $participantPic = $this->account(RoleCode::Pic, $this->inf, 'participant-pic');
        $id = $this->plans->saveProgram($faculty, $ctx, $owner->id, $draft->id, 0, null, $this->program([
            'participants' => [
                ['unit_period_id' => $this->infPeriod->id, 'planned_contribution' => 'Materi kegiatan'],
                ['unit_period_id' => $this->siPeriod->id, 'planned_contribution' => 'Pelaksanaan'],
            ],
            'pics' => [
                ['user_id' => $pic->id, 'unit_period_id' => $owner->id, 'responsibility' => 'Koordinasi'],
                ['user_id' => $participantPic->id, 'unit_period_id' => $this->infPeriod->id, 'responsibility' => 'Materi'],
            ],
        ]));

        $this->assertSame(1, DB::table('work_programs')->count());
        $this->assertDatabaseHas('work_programs', ['id' => $id, 'unit_period_id' => $owner->id]);
        $this->assertSame(2, DB::table('program_participants')->count());
        $this->assertSame(2, DB::table('program_pic_assignments')->count());
        $this->expectException(AuthorizationException::class);
        $this->plans->preview($this->operator, $this->operatorContext, $owner);
    }

    public function test_prodi_cannot_assign_sibling_participant_or_forged_pic(): void
    {
        $this->initialize();
        $draft = $this->draft();
        $otherPic = $this->account(RoleCode::Pic, $this->si, 'sibling-pic');

        foreach ([
            ['participants' => [['unit_period_id' => $this->siPeriod->id, 'planned_contribution' => 'Tidak sah']]],
            ['pics' => [['user_id' => $otherPic->id, 'unit_period_id' => $this->infPeriod->id, 'responsibility' => 'Tidak sah']]],
        ] as $override) {
            try {
                $this->plans->saveProgram($this->operator, $this->operatorContext, $this->infPeriod->id, $draft->id, 0, null, $this->program($override));
                $this->fail('Unauthorized participant or PIC accepted.');
            } catch (ValidationException $exception) {
                $this->assertNotEmpty($exception->errors());
            }
        }

        $this->assertSame(0, DB::table('work_programs')->count());
    }

    public function test_revoked_pic_is_rejected(): void
    {
        $this->initialize();
        $draft = $this->draft();
        $pic = $this->account(RoleCode::Pic, $this->inf, 'revoked-pic');
        $this->accounts->revoke($this->admin, $this->context, $this->assignment($pic)->id);

        $this->expectException(ValidationException::class);
        $this->plans->saveProgram($this->operator, $this->operatorContext, $this->infPeriod->id, $draft->id, 0, null, $this->program([
            'pics' => [['user_id' => $pic->id, 'unit_period_id' => $this->infPeriod->id, 'responsibility' => 'Koordinasi']],
        ]));
    }

    public function test_closed_unit_cannot_create_draft_and_nonempty_draft_blocks_empty_closure(): void
    {
        $this->initialize();
        $this->close($this->period, $this->si);
        $other = $this->account(RoleCode::ProgramAdmin, $this->si, 'si-planning');
        try {
            $this->plans->createDraft($other, $this->assignment($other)->id, $this->siPeriod->id);
            $this->fail('Closed unit created a draft.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('period', $exception->errors());
        }

        $this->draft();
        $this->expectException(ValidationException::class);
        $this->close($this->period, $this->inf);
    }

    public function test_academic_writes_continue_with_proposal_but_lpj_identity_blocks_pending_freeze_guard(): void
    {
        $this->initialize();
        $this->draft();
        $academic = app(AcademicAdministration::class);
        $academic->curriculum($this->operator, $this->operatorContext, $this->infPeriod->id, ['code' => 'K2026', 'name' => 'Simulasi', 'effective_year' => 2026]);
        $this->assertDatabaseHas('curricula', ['code' => 'K2026', 'unit_id' => $this->inf->id]);
        DB::table('documents')->insert(['unit_period_id' => $this->infPeriod->id, 'document_type' => 'LPJ']);

        $this->expectException(ValidationException::class);
        $academic->curriculum($this->operator, $this->operatorContext, $this->infPeriod->id, ['code' => 'OTHER', 'name' => 'Simulasi', 'effective_year' => 2026]);
    }

    public function test_document_active_pointer_cannot_reference_another_document(): void
    {
        $this->initialize();
        $first = $this->draft();
        $other = $this->account(RoleCode::ProgramAdmin, $this->si, 'si-plan');
        $second = $this->plans->createDraft($other, $this->assignment($other)->id, $this->siPeriod->id);

        $this->expectException(QueryException::class);
        DB::table('documents')->where('id', $first->document_id)->update(['active_version_id' => $second->id]);
    }

    public function test_http_draft_form_and_scope_checks(): void
    {
        $this->initialize();
        $this->actingAs($this->operator)->withSession(['siprodi.assignment_id' => $this->operatorContext]);
        $base = '/workspace/planning/'.$this->infPeriod->id;
        $this->get('/workspace/planning')->assertOk()->assertSee('Informatika Uji')->assertDontSee('Sistem Informasi Uji');
        $this->get($base)->assertOk()->assertSee('Buat draft usulan');
        $this->post($base.'/draft')->assertRedirect();
        $draft = DB::table('document_versions')->sole();
        $this->get($base.'/programs')->assertOk()->assertSee('Tambah program kerja');
        $this->post($base.'/versions/'.$draft->id.'/programs', [...$this->program(), 'lock_version' => 0])->assertRedirect();
        $program = DB::table('work_programs')->sole();
        $this->get($base.'/programs/'.$program->id)->assertOk()->assertSee('Program Simulasi');
        $this->get($base)->assertOk()->assertSee('Program Simulasi');
        $this->get('/workspace/planning/'.$this->siPeriod->id)->assertForbidden();
        $this->post('/workspace/planning/'.$this->siPeriod->id.'/draft')->assertForbidden();
    }

    public function test_parallel_semesters_have_separate_proposal_identities(): void
    {
        $this->initialize();
        $first = $this->draft();
        $even = $this->openPeriod(true);
        $second = $this->plans->createDraft($this->operator, $this->operatorContext, $this->unit($even, $this->inf)->id);

        $this->assertNotSame($first->document_id, $second->document_id);
        $this->assertSame(2, DB::table('documents')->count());
        $this->assertSame($first->template_version_id, $second->template_version_id);
    }

    public function test_preview_flags_revoked_pic_without_changing_saved_content(): void
    {
        $this->initialize();
        $draft = $this->draft();
        $pic = $this->account(RoleCode::Pic, $this->inf, 'later-revoked');
        $this->plans->saveProgram($this->operator, $this->operatorContext, $this->infPeriod->id, $draft->id, 0, null, $this->program([
            'pics' => [['user_id' => $pic->id, 'unit_period_id' => $this->infPeriod->id, 'responsibility' => 'Koordinasi']],
        ]));
        $this->accounts->revoke($this->admin, $this->context, $this->assignment($pic)->id);
        $view = $this->plans->preview($this->operator, $this->operatorContext, $this->infPeriod);

        $this->assertContains('PK-01: terdapat PIC dengan mandat tidak lagi aktif.', $view['issues']);
        $this->assertSame(1, DB::table('program_pic_assignments')->count());
    }

    public function test_foreign_work_program_identity_cannot_be_updated(): void
    {
        $this->initialize();
        $first = $this->draft();
        $other = $this->account(RoleCode::ProgramAdmin, $this->si, 'foreign-plan');
        $context = $this->assignment($other)->id;
        $second = $this->plans->createDraft($other, $context, $this->siPeriod->id);
        $foreign = $this->plans->saveProgram($other, $context, $this->siPeriod->id, $second->id, 0, null, $this->program());

        $this->expectException(AuthorizationException::class);
        $this->plans->saveProgram($this->operator, $this->operatorContext, $this->infPeriod->id, $first->id, 0, $foreign, $this->program());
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

    private function close(AcademicPeriod $period, OrganizationalUnit $unit): void
    {
        $this->periods->close($this->admin, $this->context, $period->id, $this->unit($period, $unit)->id, 'Pemeriksaan pilot kosong', true);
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
