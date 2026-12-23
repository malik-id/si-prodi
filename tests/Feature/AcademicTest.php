<?php

namespace Tests\Feature;

use App\Enums\RoleCode;
use App\Enums\UnitType;
use App\Models\AcademicPeriod;
use App\Models\Curriculum;
use App\Models\CurriculumCohort;
use App\Models\ImportRow;
use App\Models\LecturerAssignment;
use App\Models\OrganizationalUnit;
use App\Models\Student;
use App\Models\StudentSemesterRecord;
use App\Models\UnitPeriod;
use App\Models\User;
use App\Models\UserRoleAssignment;
use App\Services\Academic\AcademicAdministration;
use App\Services\Academic\AcademicReadService;
use App\Services\Academic\StudentCsvImport;
use App\Services\Access\AccessAdministration;
use App\Services\Organization\OrganizationService;
use App\Services\Periods\PeriodAdministration;
use Database\Seeders\AccessCatalogSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AcademicTest extends TestCase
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

    private AcademicAdministration $academic;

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
        $this->academic = app(AcademicAdministration::class);
    }

    protected function tearDown(): void
    {
        $this->travelBack();

        if (DB::transactionLevel() > 0) {
            DB::rollBack(0);
        }

        parent::tearDown();
    }

    public function test_curriculum_and_regular_cohort_mapping_are_idempotent(): void
    {
        $old = $this->academic->curriculum($this->operator, $this->operatorContext, $this->infPeriod->id, $this->curriculumData());
        $this->assertSame($old->id, $this->academic->curriculum($this->operator, $this->operatorContext, $this->infPeriod->id, $this->curriculumData())->id);
        $this->configure();

        $this->assertSame(1, Curriculum::query()->where('unit_id', $this->inf->id)->count());
        $this->assertSame(1, CurriculumCohort::query()->where('unit_id', $this->inf->id)->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'academic.cohort_mapped', 'unit_period_id' => $this->infPeriod->id]);
    }

    public function test_student_identity_and_semester_fact_are_idempotent(): void
    {
        $this->configure();
        $first = $this->register();
        $again = $this->register();

        $this->assertTrue($first['created']);
        $this->assertFalse($again['created']);
        $this->assertSame($first['record']->id, $again['record']->id);
        $this->assertDatabaseHas('students', ['nim' => '000123', 'unit_id' => $this->inf->id]);
        $this->assertSame(1, StudentSemesterRecord::query()->count());
    }

    public function test_semester_status_does_not_overwrite_previous_period(): void
    {
        $this->configure();
        $first = $this->register();
        $even = $this->openPeriod(true);
        $next = $this->academic->student($this->operator, $this->operatorContext, $this->unit($even, $this->inf)->id, $this->studentData(['status' => 'LEAVE']));

        $this->assertSame($first['record']->student_id, $next['record']->student_id);
        $this->assertSame('ACTIVE', $first['record']->fresh()->status);
        $this->assertSame('LEAVE', $next['record']->status);
        $this->assertSame(2, StudentSemesterRecord::query()->count());
    }

    public function test_conflicting_status_cannot_silently_overwrite_record(): void
    {
        $this->configure();
        $this->register();

        $this->expectException(ValidationException::class);
        $this->register(['status' => 'LEAVE']);
    }

    public function test_missing_regular_mapping_is_rejected(): void
    {
        $this->expectException(ValidationException::class);
        $this->register();
    }

    public function test_transfer_requires_explicit_curriculum(): void
    {
        $this->configure();
        $this->expectException(ValidationException::class);
        $this->register(['entry_path' => 'ALIH_JENJANG']);
    }

    public function test_transfer_accepts_explicit_local_curriculum(): void
    {
        $this->configure();
        $record = $this->register(['entry_path' => 'ALIH_JENJANG', 'curriculum_code' => 'K2023']);

        $this->assertSame('ALIH_JENJANG', Student::query()->findOrFail($record['record']->student_id)->entry_path);
    }

    public function test_program_cannot_create_data_in_another_program(): void
    {
        $this->expectException(AuthorizationException::class);
        $this->academic->curriculum($this->operator, $this->operatorContext, $this->siPeriod->id, $this->curriculumData());
    }

    public function test_same_nim_in_other_program_is_conflict_not_duplicate_student(): void
    {
        $this->configure();
        $this->register();
        $other = $this->account(RoleCode::ProgramAdmin, $this->si, 'other-operator');
        $ctx = $this->assignment($other)->id;
        $this->academic->curriculum($other, $ctx, $this->siPeriod->id, $this->curriculumData());
        $this->academic->mapCohort($other, $ctx, $this->siPeriod->id, $this->mapping());

        $this->expectException(ValidationException::class);
        $this->academic->student($other, $ctx, $this->siPeriod->id, $this->studentData());
    }

    public function test_course_is_configured_per_curriculum_and_validated(): void
    {
        $this->configure();
        $course = ['curriculum_code' => 'K2023', 'code' => 'TEST01', 'name' => 'Mata Kuliah Simulasi', 'semester_no' => 3, 'credits' => '3.00', 'course_type' => 'REQUIRED'];
        $record = $this->academic->course($this->operator, $this->operatorContext, $this->infPeriod->id, $course);

        $this->assertSame('3.00', $record->credits);
        $this->assertSame($record->id, $this->academic->course($this->operator, $this->operatorContext, $this->infPeriod->id, $course)->id);
        $this->expectException(ValidationException::class);
        $this->academic->course($this->operator, $this->operatorContext, $this->infPeriod->id, array_replace($course, ['credits' => '0']));
    }

    public function test_faculty_summary_counts_unique_lecturers_and_denies_other_details(): void
    {
        $this->configure();
        $this->register();
        $this->academic->lecturer($this->operator, $this->operatorContext, $this->infPeriod->id, ['personnel_code' => 'D001', 'name' => 'Dosen Simulasi']);
        $this->academic->assignLecturer($this->operator, $this->operatorContext, $this->infPeriod->id, ['personnel_code' => 'D001', 'assignment_type' => 'HOMEBASE']);
        $facultyAdmin = $this->account(RoleCode::FacultyAdmin, $this->faculty, 'faculty-operator');
        $ctx = $this->assignment($facultyAdmin)->id;
        $this->academic->assignLecturer($facultyAdmin, $ctx, $this->siPeriod->id, ['personnel_code' => 'D001', 'assignment_type' => 'TEACHING']);
        $read = app(AcademicReadService::class);
        $summary = $read->summary($facultyAdmin, $ctx, $this->period, $this->unit($this->period, $this->faculty)->id, now('UTC')->addSecond());

        $this->assertSame(1, $summary['students']);
        $this->assertSame(1, $summary['lecturers']);
        $this->assertSame(2, $summary['assignments']);
        $this->assertFalse($read->detailed($facultyAdmin, $ctx, $this->infPeriod));
        $this->assertSame(2, LecturerAssignment::query()->count());
    }

    public function test_closed_period_rejects_academic_mutation(): void
    {
        $this->close($this->period, $this->inf);

        $this->expectException(ValidationException::class);
        $this->academic->curriculum($this->operator, $this->operatorContext, $this->infPeriod->id, $this->curriculumData());
    }

    public function test_nonempty_academic_period_cannot_use_empty_pilot_closure(): void
    {
        $this->configure();
        $this->register();

        $this->expectException(ValidationException::class);
        $this->close($this->period, $this->inf);
    }

    public function test_cutoff_counts_recorded_facts_only(): void
    {
        $this->configure();
        $before = now('UTC')->subSecond();
        $this->register();
        $read = app(AcademicReadService::class);

        $this->assertSame(0, $read->summary($this->operator, $this->operatorContext, $this->period, $this->infPeriod->id, $before)['students']);
        $this->assertSame(1, $read->summary($this->operator, $this->operatorContext, $this->period, $this->infPeriod->id, now('UTC')->addSecond())['students']);
    }

    public function test_csv_preview_commit_and_replay_are_idempotent(): void
    {
        $this->configure();
        $import = app(StudentCsvImport::class);
        $batch = $this->preview("000124,Mahasiswa Simulasi,2023,REGULAR,,ACTIVE\n");

        $this->assertSame('VALIDATED', $batch->status);
        $this->assertSame(0, StudentSemesterRecord::query()->count());
        $committed = $import->commit($this->operator, $this->operatorContext, $this->infPeriod->id, $batch->id);
        $this->assertSame('COMMITTED', $committed->status);
        $this->assertSame(1, $committed->summary['imported']);
        $this->assertNull(ImportRow::query()->where('import_batch_id', $batch->id)->sole()->normalized_payload);
        $import->commit($this->operator, $this->operatorContext, $this->infPeriod->id, $batch->id);
        $second = $this->preview("000124,Mahasiswa Simulasi,2023,REGULAR,,ACTIVE\n");
        $this->assertSame(1, $second->summary['duplicate']);
        $import->commit($this->operator, $this->operatorContext, $this->infPeriod->id, $second->id);
        $this->assertSame(1, StudentSemesterRecord::query()->count());
    }

    public function test_csv_invalid_and_duplicate_rows_prevent_commit(): void
    {
        $this->configure();
        $batch = $this->preview("000124,Mahasiswa Simulasi,2023,REGULAR,,ACTIVE\n000124,Mahasiswa Simulasi,2023,REGULAR,,ACTIVE\n000125,Mahasiswa Simulasi,2023,REGULAR,,BAD\n");

        $this->assertSame('PREVIEW', $batch->status);
        $this->assertSame(2, $batch->summary['invalid']);
        $this->assertSame(0, StudentSemesterRecord::query()->count());
        $this->expectException(ValidationException::class);
        app(StudentCsvImport::class)->commit($this->operator, $this->operatorContext, $this->infPeriod->id, $batch->id);
    }

    public function test_csv_commit_revalidates_and_rolls_back_entire_batch(): void
    {
        $this->configure();
        $batch = $this->preview("000124,Mahasiswa A,2023,REGULAR,,ACTIVE\n000123,Mahasiswa Simulasi,2023,REGULAR,,ACTIVE\n");
        $this->register(['status' => 'LEAVE']);

        try {
            app(StudentCsvImport::class)->commit($this->operator, $this->operatorContext, $this->infPeriod->id, $batch->id);
            $this->fail('Commit with conflicting semester fact must fail.');
        } catch (ValidationException) {
            $this->assertSame('VALIDATED', $batch->fresh()->status);
            $this->assertSame(1, StudentSemesterRecord::query()->count());
            $this->assertDatabaseMissing('students', ['nim' => '000124']);
        }
    }

    public function test_academic_http_view_and_cross_scope_are_enforced(): void
    {
        $this->configure();
        $this->register();
        $this->actingAs($this->operator)->withSession(['siprodi.assignment_id' => $this->operatorContext]);

        $this->get('/workspace/academic')->assertOk()->assertSee('Informatika Uji')->assertDontSee('Sistem Informasi Uji');
        $this->get('/workspace/academic/'.$this->infPeriod->id)->assertOk()->assertSee('000123');
        $this->get('/workspace/academic/'.$this->siPeriod->id)->assertForbidden();
        $this->post('/workspace/academic/'.$this->siPeriod->id.'/master/student', $this->studentData())->assertForbidden();
    }

    private function configure(): void
    {
        $this->academic->curriculum($this->operator, $this->operatorContext, $this->infPeriod->id, $this->curriculumData());
        $this->academic->mapCohort($this->operator, $this->operatorContext, $this->infPeriod->id, $this->mapping());
    }

    private function curriculumData(): array
    {
        return ['code' => 'K2023', 'name' => 'Kurikulum Simulasi 2023', 'effective_year' => 2023];
    }

    private function mapping(): array
    {
        return ['curriculum_code' => 'K2023', 'cohort_year' => 2023, 'entry_path' => 'REGULAR'];
    }

    private function studentData(array $override = []): array
    {
        return array_replace(['nim' => '000123', 'name' => 'Mahasiswa Simulasi', 'cohort_year' => 2023, 'entry_path' => 'REGULAR', 'curriculum_code' => null, 'status' => 'ACTIVE'], $override);
    }

    private function register(array $override = []): array
    {
        return $this->academic->student($this->operator, $this->operatorContext, $this->infPeriod->id, $this->studentData($override));
    }

    private function preview(string $rows): \App\Models\ImportBatch
    {
        $path = tempnam(sys_get_temp_dir(), 'siprodi-csv-');
        try {
            file_put_contents($path, "nim,name,cohort_year,entry_path,curriculum_code,status\n".$rows);

            return app(StudentCsvImport::class)->preview($this->operator, $this->operatorContext, $this->infPeriod->id, $path);
        } finally {
            unlink($path);
        }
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
