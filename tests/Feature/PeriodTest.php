<?php

namespace Tests\Feature;

use App\Enums\AuthorizationStatus;
use App\Enums\PermissionScope;
use App\Enums\PeriodStatus;
use App\Enums\RoleCode;
use App\Enums\UnitType;
use App\Models\AcademicPeriod;
use App\Models\AuditLog;
use App\Models\AuthorizationRequest;
use App\Models\OrganizationalUnit;
use App\Models\Permission;
use App\Models\RolePermission;
use App\Models\UnitPeriod;
use App\Models\User;
use App\Models\UserRoleAssignment;
use App\Services\Access\AccessAdministration;
use App\Services\Organization\OrganizationService;
use App\Services\Periods\PeriodAccess;
use App\Services\Periods\PeriodAdministration;
use App\Services\Periods\PeriodClosureGuard;
use App\Services\Periods\PeriodWriteGuard;
use Carbon\CarbonImmutable;
use Database\Seeders\AccessCatalogSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PeriodTest extends TestCase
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

    private OrganizationalUnit $otherFaculty;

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
        $this->otherFaculty = $this->organization->createUnit($university->id, UnitType::Faculty, 'OTHER', 'Fakultas Lain Uji', $this->root->id);
        $this->admin = $this->accounts->bootstrapAdmin('PERIOD-TEST', 'Admin Uji', 'period-admin@example.test', 'FixturePassword12');
        $this->context = $this->assignment($this->admin)->id;
    }

    protected function tearDown(): void
    {
        $this->travelBack();

        if (DB::transactionLevel() > 0) {
            DB::rollBack(0);
        }

        parent::tearDown();
    }

    public function test_draft_validates_dates_and_converts_wita_deadlines_to_utc(): void
    {
        $period = $this->periods->create($this->admin, $this->context, $this->schedule());

        $this->assertSame(PeriodStatus::Draft, $period->status);
        $this->assertSame('2026/2027 — Ganjil', $period->label());
        $this->assertSame('2026-08-10', $period->fresh()->start_date->format('Y-m-d'));
        $this->assertSame('2026-07-31 08:00:00', $period->fresh()->proposal_due_at->format('Y-m-d H:i:s'));
        $this->assertSame(0, $period->unitPeriods()->count());
        $this->assertFalse($period->deadlinePassed('PROPOSAL', $period->proposal_due_at));
        $this->assertTrue($period->deadlinePassed('PROPOSAL', $period->proposal_due_at->addMicrosecond()));
        $this->assertDatabaseHas('audit_logs', ['action' => 'period.created', 'object_id' => $period->id]);
    }

    public function test_duplicate_period_is_rejected(): void
    {
        $this->periods->create($this->admin, $this->context, $this->schedule());

        $this->expectException(ValidationException::class);
        $this->periods->create($this->admin, $this->context, $this->schedule());
    }

    public function test_invalid_dates_and_deadline_order_are_rejected(): void
    {
        foreach ([
            ['end_date' => '2026-01-01'],
            ['start_date' => '2025-08-01'],
            ['proposal_due_at' => '2027-03-01T16:00'],
            ['report_due_at' => '2026-08-01T16:00'],
        ] as $override) {
            try {
                $this->periods->create($this->admin, $this->context, array_replace($this->schedule(), $override));
                $this->fail('Invalid period schedule was accepted.');
            } catch (ValidationException $exception) {
                $this->assertNotEmpty($exception->errors());
            }
        }

        $this->assertSame(0, AcademicPeriod::query()->count());
    }

    public function test_open_requires_deadlines_and_draft_can_be_updated(): void
    {
        $period = $this->periods->create($this->admin, $this->context, array_replace($this->schedule(), ['report_due_at' => null]));

        try {
            $this->periods->open($this->admin, $this->context, $period->id);
            $this->fail('Incomplete draft opened.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('period', $exception->errors());
        }

        $this->periods->updateDraft($this->admin, $this->context, $period->id, $this->schedule());
        $this->periods->open($this->admin, $this->context, $period->id);
        $this->assertSame(PeriodStatus::Open, $period->fresh()->status);

        $this->expectException(ValidationException::class);
        $this->periods->updateDraft($this->admin, $this->context, $period->id, $this->schedule());
    }

    public function test_open_snapshots_hierarchy_and_obligations(): void
    {
        $period = $this->openPeriod();
        $root = $this->unit($period, $this->root);
        $faculty = $this->unit($period, $this->faculty);
        $inf = $this->unit($period, $this->inf);

        $this->assertSame(5, $period->unitPeriods()->count());
        $this->assertNull($root->parent_unit_period_id);
        $this->assertFalse($root->requires_proposal);
        $this->assertFalse($root->requires_report);
        $this->assertTrue($faculty->requires_proposal);
        $this->assertTrue($inf->requires_report);
        $this->assertSame($root->id, $faculty->parent_unit_period_id);
        $this->assertSame($faculty->id, $inf->parent_unit_period_id);
        $this->assertSame(5, $period->unitPeriods()->where('status', 'OPEN')->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'unit_period.opened', 'unit_period_id' => $inf->id]);
    }

    public function test_parallel_periods_and_unit_closure_are_independent(): void
    {
        $odd = $this->openPeriod();
        $even = $this->openPeriod(true);

        $this->close($odd, $this->inf);

        $this->assertSame(2, AcademicPeriod::query()->where('status', 'OPEN')->count());
        $this->assertSame(PeriodStatus::Closed, $this->unit($odd, $this->inf)->status);
        $this->assertSame(PeriodStatus::Open, $this->unit($odd, $this->si)->status);
        $this->assertSame(PeriodStatus::Open, $this->unit($even, $this->inf)->status);
    }

    public function test_snapshot_is_not_changed_by_program_move_or_new_unit(): void
    {
        $period = $this->openPeriod();
        $former = $this->unit($period, $this->faculty);
        $this->travel(1)->seconds();
        $this->organization->moveStudyProgram($this->inf->id, $this->otherFaculty->id);
        $this->organization->createUnit($this->root->university_id, UnitType::StudyProgram, 'NEW', 'Program Baru', $this->faculty->id);
        $next = $this->openPeriod(true);

        $this->assertSame($former->id, $this->unit($period, $this->inf)->parent_unit_period_id);
        $this->assertSame(5, $period->unitPeriods()->count());
        $this->assertSame(6, $next->unitPeriods()->count());
        $this->assertSame($this->unit($next, $this->otherFaculty)->id, $this->unit($next, $this->inf)->parent_unit_period_id);
    }

    public function test_period_access_intersects_current_and_historical_scope(): void
    {
        $period = $this->openPeriod();
        $oldDean = $this->account(RoleCode::Dean, $this->faculty, 'old-dean');
        $newDean = $this->account(RoleCode::Dean, $this->otherFaculty, 'new-dean');
        $scope = app(PeriodAccess::class);
        $this->travel(1)->seconds();
        $this->organization->moveStudyProgram($this->inf->id, $this->otherFaculty->id);

        $this->assertFalse($scope->units($oldDean, $this->assignment($oldDean)->id, $period)->contains('unit_id', $this->inf->id));
        $this->assertFalse($scope->units($newDean, $this->assignment($newDean)->id, $period)->contains('unit_id', $this->inf->id));
        $this->assertTrue($scope->units($this->admin, $this->context, $period)->contains('unit_id', $this->inf->id));
    }

    public function test_parent_cannot_close_before_children_and_review_is_required(): void
    {
        $period = $this->openPeriod();

        foreach ([[$this->faculty, true], [$this->inf, false]] as [$unit, $reviewed]) {
            try {
                $this->periods->close($this->admin, $this->context, $period->id, $this->unit($period, $unit)->id, 'Pemeriksaan pilot', $reviewed);
                $this->fail('Unsafe closure was accepted.');
            } catch (ValidationException $exception) {
                $this->assertNotEmpty($exception->errors());
            }
        }

        $this->assertSame(5, $period->unitPeriods()->where('status', 'OPEN')->count());
    }

    public function test_closure_guard_blocks_when_business_schema_exists(): void
    {
        Schema::shouldReceive('hasTable')->once()->with('documents')->andReturn(true);

        $this->expectException(ValidationException::class);
        app(PeriodClosureGuard::class)->assertEmptyPilotReviewed(true);
    }

    public function test_reopen_requires_explicit_permission_and_reason(): void
    {
        $period = $this->openPeriod();
        $this->close($period, $this->inf);

        try {
            $this->periods->requestReopen($this->admin, $this->context, $period->id, $this->unit($period, $this->inf)->id, ' ');
            $this->fail('Blank reopening reason accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('reason', $exception->errors());
        }

        $request = $this->request($period, $this->inf);
        RolePermission::query()->where('role_id', $this->assignment($this->admin)->role_id)
            ->where('permission_id', Permission::query()->where('code', 'period.reopen')->sole()->id)->delete();

        try {
            $this->periods->decideReopen($this->admin, $this->context, $period->id, $request->id, true, 'Validasi');
            $this->fail('Decision without period.reopen accepted.');
        } catch (AuthorizationException) {
            $this->assertSame(AuthorizationStatus::Pending, $request->fresh()->status);
            $this->assertSame(PeriodStatus::Closed, $this->unit($period, $this->inf)->status);
        }
    }

    public function test_reopen_request_is_unique_pending_and_consumed_once_with_audit(): void
    {
        $period = $this->openPeriod();
        $this->close($period, $this->inf);
        $request = $this->request($period, $this->inf);

        try {
            $this->request($period, $this->inf);
            $this->fail('Duplicate pending request accepted.');
        } catch (ValidationException $exception) {
            $this->assertNotEmpty($exception->errors());
        }

        $this->periods->decideReopen($this->admin, $this->context, $period->id, $request->id, true, 'Verifikasi pilot');
        $this->assertSame(AuthorizationStatus::Consumed, $request->fresh()->status);
        $this->assertSame($this->context, $request->fresh()->decided_assignment_id);
        $this->assertSame(PeriodStatus::Open, $this->unit($period, $this->inf)->status);
        $event = AuditLog::query()->where('action', 'period.reopened')->sole();
        $this->assertSame($this->unit($period, $this->inf)->id, $event->unit_period_id);
        $this->assertSame($request->id, $event->changes['authorization_request_id']);
        $this->assertSame('CLOSED', $event->changes['from_status']);
        $this->assertSame('OPEN', $event->changes['to_status']);

        $this->expectException(ValidationException::class);
        $this->periods->decideReopen($this->admin, $this->context, $period->id, $request->id, true, 'Ulangi');
    }

    public function test_rejection_leaves_period_closed_and_keeps_history(): void
    {
        $period = $this->openPeriod();
        $this->close($period, $this->inf);
        $request = $this->request($period, $this->inf);

        $this->periods->decideReopen($this->admin, $this->context, $period->id, $request->id, false, 'Belum memenuhi persyaratan');

        $this->assertSame(AuthorizationStatus::Rejected, $request->fresh()->status);
        $this->assertSame(PeriodStatus::Closed, $this->unit($period, $this->inf)->status);
        $this->assertSame('Belum memenuhi persyaratan', $request->fresh()->decision_note);
        $this->assertNotSame($request->id, $this->request($period, $this->inf)->id);
    }

    public function test_root_closure_and_reopen_do_not_cascade_to_child_units(): void
    {
        $period = $this->openPeriod();
        foreach ([$this->inf, $this->si, $this->faculty, $this->otherFaculty, $this->root] as $unit) {
            $this->close($period, $unit);
        }

        $this->assertSame(PeriodStatus::Closed, $period->fresh()->status);

        try {
            $this->request($period, $this->inf);
            $this->fail('Child reopen requested while root closed.');
        } catch (ValidationException $exception) {
            $this->assertNotEmpty($exception->errors());
        }

        $request = $this->request($period, $this->root);
        $this->periods->decideReopen($this->admin, $this->context, $period->id, $request->id, true, 'Buka akar');

        $this->assertSame(PeriodStatus::Open, $period->fresh()->status);
        $this->assertSame(PeriodStatus::Closed, $this->unit($period, $this->faculty)->status);
        $this->assertSame(PeriodStatus::Closed, $this->unit($period, $this->inf)->status);
    }

    public function test_pending_child_reopen_blocks_parent_closure(): void
    {
        $period = $this->openPeriod();
        $this->close($period, $this->inf);
        $this->close($period, $this->si);
        $this->request($period, $this->inf);

        $this->expectException(ValidationException::class);
        $this->close($period, $this->faculty);
    }

    public function test_write_guard_denies_closed_period_and_allows_only_explicitly_permitted_open_unit(): void
    {
        $period = $this->openPeriod();
        $operator = $this->account(RoleCode::ProgramAdmin, $this->inf, 'operator');
        $assignment = $this->assignment($operator);
        $guard = app(PeriodWriteGuard::class);
        $unit = $this->unit($period, $this->inf);
        RolePermission::query()->forceCreate([
            'role_id' => $assignment->role_id,
            'permission_id' => Permission::query()->where('code', 'academic.manage')->sole()->id,
            'scope' => PermissionScope::Self,
        ]);

        $this->assertSame($unit->id, $guard->withinOpenPeriod($operator, $assignment->id, $unit->id, 'academic.manage', fn (UnitPeriod $record) => $record->id));

        $this->close($period, $this->inf);
        $called = false;
        try {
            $guard->withinOpenPeriod($operator, $assignment->id, $unit->id, 'academic.manage', function () use (&$called): void {
                $called = true;
            });
            $this->fail('Closed period write accepted.');
        } catch (ValidationException) {
            $this->assertFalse($called);
        }

        $this->expectException(AuthorizationException::class);
        $guard->withinOpenPeriod($operator, $assignment->id, $this->unit($period, $this->si)->id, 'academic.manage', fn () => null);
    }

    public function test_http_periods_are_scoped_and_context_switch_clears_selection(): void
    {
        $period = $this->openPeriod();
        $head = $this->account(RoleCode::HeadOfProgram, $this->inf, 'head');
        $context = $this->assignment($head)->id;
        $this->actingAs($head)->withSession(['siprodi.assignment_id' => $context]);

        $this->get('/workspace/periods')->assertOk()->assertSee('2026/2027');
        $this->get('/workspace/periods/'.$period->id)->assertOk()->assertSee('Informatika Uji')->assertDontSee('Sistem Informasi Uji');
        $this->post('/workspace/periods/'.$period->id.'/units/'.$this->unit($period, $this->si)->id.'/select')->assertForbidden();
        $unitId = $this->unit($period, $this->inf)->id;
        $this->post('/workspace/periods/'.$period->id.'/units/'.$unitId.'/select')->assertRedirect()->assertSessionHas('siprodi.unit_period_id', $unitId);
        $this->post('/workspace/context', ['assignment_id' => $context])->assertRedirect()->assertSessionMissing('siprodi.unit_period_id');
        $this->post('/workspace/periods/'.$period->id.'/units/'.$unitId.'/close', ['reason' => 'Tidak sah', 'reviewed' => '1'])->assertForbidden();
    }

    public function test_admin_http_create_open_and_detail_render(): void
    {
        $this->actingAs($this->admin)->withSession(['siprodi.assignment_id' => $this->context]);
        $this->get('/workspace/periods')->assertOk()->assertSee('Buat periode draft');
        $this->post('/workspace/periods', $this->schedule())->assertRedirect();
        $period = AcademicPeriod::query()->sole();
        $this->get('/workspace/periods/'.$period->id)->assertOk()->assertSee('Buka periode');
        $this->post('/workspace/periods/'.$period->id.'/open')->assertRedirect();
        $this->get('/workspace/periods/'.$period->id)->assertOk()->assertSee('Informatika Uji')->assertSee('Sistem Informasi Uji')->assertSee('Tutup periode unit');
        $target = $this->unit($period, $this->inf);
        $this->post('/workspace/periods/'.$period->id.'/units/'.$target->id.'/close', ['reason' => 'Pemeriksaan pilot', 'reviewed' => '1'])->assertRedirect();
        $this->post('/workspace/periods/'.$period->id.'/units/'.$target->id.'/reopen', ['reason' => 'Koreksi pilot'])->assertRedirect();
        $request = AuthorizationRequest::query()->sole();
        $this->get('/workspace/periods/'.$period->id)->assertOk()->assertSee('Koreksi pilot');
        $this->post('/workspace/periods/'.$period->id.'/requests/'.$request->id.'/decide', ['decision' => 'approve', 'note' => 'Verifikasi pilot'])->assertRedirect();
        $this->assertSame(AuthorizationStatus::Consumed, $request->fresh()->status);
    }

    public function test_cross_university_period_cannot_be_managed_or_viewed(): void
    {
        $university = $this->organization->createUniversity('OUTSIDE', 'Universitas Luar Uji');
        $outside = $this->accounts->bootstrapAdmin('OUTSIDE', 'Admin Luar', 'outside@example.test', 'FixturePassword12');
        $period = $this->periods->create($outside, $this->assignment($outside)->id, $this->schedule());
        $this->assertSame($university->id, $period->university_id);

        $this->actingAs($this->admin)->withSession(['siprodi.assignment_id' => $this->context]);
        $this->get('/workspace/periods/'.$period->id)->assertNotFound();
        $this->post('/workspace/periods/'.$period->id.'/open')->assertForbidden();
    }

    public function test_reopen_request_cannot_be_consumed_through_another_period(): void
    {
        $odd = $this->openPeriod();
        $even = $this->openPeriod(true);
        $this->close($odd, $this->inf);
        $request = $this->request($odd, $this->inf);

        try {
            $this->periods->decideReopen($this->admin, $this->context, $even->id, $request->id, true, 'Cross period');
            $this->fail('Wrong period accepted.');
        } catch (AuthorizationException) {
            $this->assertSame(AuthorizationStatus::Pending, $request->fresh()->status);
            $this->assertSame(PeriodStatus::Closed, $this->unit($odd, $this->inf)->status);
        }
    }

    public function test_authorization_request_rejects_other_types_until_target_modules_exist(): void
    {
        $period = $this->openPeriod();

        $this->expectException(QueryException::class);
        AuthorizationRequest::query()->forceCreate([
            'unit_period_id' => $this->unit($period, $this->inf)->id,
            'request_type' => 'REVISE_FINAL',
            'requested_by' => $this->admin->id,
            'reason' => 'Invalid fixture',
            'status' => AuthorizationStatus::Pending,
        ]);
    }

    public function test_restored_audit_foreign_key_rejects_invalid_unit_period(): void
    {
        $this->expectException(QueryException::class);
        AuditLog::query()->forceCreate([
            'actor_user_id' => $this->admin->id,
            'unit_id' => $this->root->id,
            'unit_period_id' => PHP_INT_MAX,
            'action' => 'fixture.invalid',
            'object_type' => 'unit_period',
            'correlation_id' => 'invalid-fk-fixture',
            'occurred_at' => now('UTC'),
        ]);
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

    private function request(AcademicPeriod $period, OrganizationalUnit $unit): AuthorizationRequest
    {
        return $this->periods->requestReopen($this->admin, $this->context, $period->id, $this->unit($period, $unit)->id, 'Koreksi periode pilot');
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
