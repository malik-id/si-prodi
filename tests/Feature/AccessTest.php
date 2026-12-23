<?php

namespace Tests\Feature;

use App\Enums\PermissionScope;
use App\Enums\RoleCode;
use App\Enums\UnitType;
use App\Models\AuditLog;
use App\Models\OrganizationalUnit;
use App\Models\Permission;
use App\Models\Role;
use App\Models\RolePermission;
use App\Models\User;
use App\Models\UserRoleAssignment;
use App\Services\Access\AccessAdministration;
use App\Services\Access\AccessResolver;
use App\Services\Organization\OrganizationService;
use Carbon\CarbonImmutable;
use Database\Seeders\AccessCatalogSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AccessTest extends TestCase
{
    private AccessAdministration $adminService;

    private AccessResolver $access;

    private OrganizationService $organization;

    private User $admin;

    private int $context;

    private OrganizationalUnit $root;

    private OrganizationalUnit $faculty;

    private OrganizationalUnit $inf;

    private OrganizationalUnit $si;

    private OrganizationalUnit $otherFaculty;

    private OrganizationalUnit $otherProgram;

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
        $this->access = app(AccessResolver::class);
        $this->adminService = app(AccessAdministration::class);
        $this->organization = app(OrganizationService::class);

        $university = $this->organization->createUniversity('TEST-ORG', 'Universitas Simulasi');
        $this->root = $university->units()->where('unit_type', UnitType::University->value)->sole();
        $this->faculty = $this->organization->createUnit($university->id, UnitType::Faculty, 'FAC', 'Fakultas Simulasi', $this->root->id);
        $this->inf = $this->organization->createUnit($university->id, UnitType::StudyProgram, 'INF', 'Informatika Uji', $this->faculty->id);
        $this->si = $this->organization->createUnit($university->id, UnitType::StudyProgram, 'SI', 'Sistem Informasi Uji', $this->faculty->id);
        $this->otherFaculty = $this->organization->createUnit($university->id, UnitType::Faculty, 'OTHER', 'Fakultas Lain Uji', $this->root->id);
        $this->otherProgram = $this->organization->createUnit($university->id, UnitType::StudyProgram, 'OTHER-PROG', 'Prodi Lain Uji', $this->otherFaculty->id);

        $this->admin = $this->adminService->bootstrapAdmin('TEST-ORG', 'Administrator Uji', 'admin@example.test', 'FixturePassword12');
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

    public function test_catalog_is_idempotent_and_has_nine_roles_without_default_accounts(): void
    {
        $users = User::query()->count();
        $grants = RolePermission::query()->count();
        $permissions = Permission::query()->count();
        $this->seed(AccessCatalogSeeder::class);

        $this->assertSame(9, Role::query()->count());
        $this->assertSame(47, $permissions);
        $this->assertSame($permissions, Permission::query()->count());
        $this->assertSame($grants, RolePermission::query()->count());
        $this->assertSame($users, User::query()->count());
    }

    public function test_bootstrap_is_single_use_and_password_is_hashed(): void
    {
        $this->assertTrue(Hash::check('FixturePassword12', $this->admin->password));
        $this->assertNotSame('FixturePassword12', $this->admin->password);
        $this->assertDatabaseHas('audit_logs', ['action' => 'assignment.bootstrapped', 'unit_id' => $this->root->id]);
        $this->expectException(ValidationException::class);
        $this->adminService->bootstrapAdmin('TEST-ORG', 'Second Admin', 'second@example.test', 'FixturePassword12');
    }

    public function test_admin_does_not_automatically_gain_business_permissions(): void
    {
        $this->assertTrue($this->access->allows($this->admin, $this->context, 'organization.manage', $this->si->id));
        $this->assertFalse($this->access->allows($this->admin, $this->context, 'academic.read', $this->si->id));
        $this->assertFalse($this->access->allows($this->admin, $this->context, 'plan.decide', $this->si->id));
        $this->assertFalse($this->access->allows($this->admin, $this->context, 'report.read', $this->si->id));
    }

    public function test_guest_and_unassigned_user_cannot_access_workspace(): void
    {
        $this->get('/workspace')->assertRedirect(route('auth.login'));
        $unassigned = User::factory()->create();

        $this->actingAs($unassigned)->get('/workspace')->assertForbidden();
        $this->get('/admin')->assertForbidden();
        $this->assertFalse($unassigned->canUseWorkspace());
    }

    public function test_head_of_program_cannot_access_other_program_directly(): void
    {
        $head = $this->account(RoleCode::HeadOfProgram, $this->inf, 'head');
        $assignment = $this->assignment($head);
        $this->actingAs($head)->get('/admin')->assertRedirect(route('workspace.index'));
        $this->get('/workspace')->assertOk();
        $this->post('/workspace/context', ['assignment_id' => $assignment->id])->assertRedirect(route('workspace.index'));
        $this->get('/workspace')->assertOk()->assertSee('Informatika Uji')->assertDontSee('Sistem Informasi Uji');
        $this->get('/workspace/units/'.$this->inf->id)->assertOk();
        $this->get('/workspace/units/'.$this->si->id)->assertNotFound();
        $this->get('/workspace/units/'.$this->otherProgram->id)->assertNotFound();
    }

    public function test_dean_can_read_children_but_not_mutate_or_access_other_faculty(): void
    {
        $dean = $this->account(RoleCode::Dean, $this->faculty, 'dean');
        $assignment = $this->assignment($dean);
        $this->actingAs($dean)->withSession(['siprodi.assignment_id' => $assignment->id]);

        $this->get('/workspace')->assertOk()->assertSee('Informatika Uji')->assertSee('Sistem Informasi Uji')->assertDontSee('Prodi Lain Uji');
        $this->get('/workspace/units/'.$this->si->id)->assertOk();
        $this->post('/workspace/units/'.$this->si->id.'/update', ['operation' => 'rename', 'name' => 'Tidak Sah'])->assertForbidden();
        $this->get('/workspace/units/'.$this->otherProgram->id)->assertNotFound();
        $this->assertSame('Sistem Informasi Uji', $this->si->fresh()->name);
    }

    public function test_forged_assignment_and_scope_switch_are_denied(): void
    {
        $head = $this->account(RoleCode::HeadOfProgram, $this->inf, 'head');
        $this->actingAs($head)->post('/workspace/context', ['assignment_id' => $this->context])->assertForbidden();
        $this->withSession(['siprodi.assignment_id' => $this->context])->get('/workspace/units/'.$this->si->id)->assertForbidden();
    }

    public function test_multi_role_context_does_not_union_permissions(): void
    {
        $head = $this->account(RoleCode::HeadOfProgram, $this->inf, 'head');
        $first = $this->assignment($head);
        $second = $this->adminService->grant($this->admin, $this->context, $head->id, $this->si->id, RoleCode::ProgramAdmin);
        $this->actingAs($head);

        $this->post('/workspace/context', ['assignment_id' => $first->id])->assertRedirect();
        $this->get('/workspace/units/'.$this->si->id)->assertNotFound();
        $this->post('/workspace/context', ['assignment_id' => $second->id])->assertRedirect();
        $this->get('/workspace/units/'.$this->inf->id)->assertNotFound();
        $this->get('/workspace/units/'.$this->si->id)->assertOk();

        $this->adminService->revoke($this->admin, $this->context, $second->id);
        $this->get('/workspace/units/'.$this->si->id)->assertForbidden();
        $this->get('/workspace')->assertOk()->assertSessionMissing('siprodi.assignment_id');
    }

    public function test_revocation_of_only_role_blocks_existing_session(): void
    {
        $head = $this->account(RoleCode::HeadOfProgram, $this->inf, 'head');
        $assignment = $this->assignment($head);
        $this->actingAs($head)->withSession(['siprodi.assignment_id' => $assignment->id])->get('/workspace')->assertOk();

        $this->adminService->revoke($this->admin, $this->context, $assignment->id);

        $this->get('/workspace')->assertForbidden();
        $this->get('/admin')->assertForbidden();
        $this->assertDatabaseHas('audit_logs', ['action' => 'assignment.revoked', 'object_id' => $assignment->id]);
    }

    public function test_expiry_boundary_and_future_assignment_are_denied(): void
    {
        $start = CarbonImmutable::parse('2026-12-23 08:00:00', 'UTC');
        $this->travelTo($start->addYear());
        $head = $this->account(RoleCode::HeadOfProgram, $this->inf, 'head', $start->addYear()->addHour());
        $assignment = $this->assignment($head);

        $this->assertNotNull($this->access->resolve($head, $assignment->id));
        $this->travelTo($assignment->valid_to);
        $this->assertNull($this->access->resolve($head, $assignment->id));

        $this->travelTo($assignment->valid_from->subMicrosecond());
        $this->assertNull($this->access->resolve($head, $assignment->id));
    }

    public function test_delegation_is_bounded_and_source_revocation_blocks_delegate(): void
    {
        $source = $this->account(RoleCode::HeadOfProgram, $this->inf, 'source', CarbonImmutable::now('UTC')->addDays(2));
        $delegate = $this->account(RoleCode::ProgramAdmin, $this->inf, 'delegate');
        $parent = $this->assignment($source);
        $grant = $this->adminService->grant($this->admin, $this->context, $delegate->id, $this->inf->id, RoleCode::HeadOfProgram, CarbonImmutable::now('UTC')->addDay(), $parent->id);

        $this->assertNotNull($this->access->resolve($delegate, $grant->id));
        $this->adminService->revoke($this->admin, $this->context, $parent->id);
        $this->assertNull($this->access->resolve($delegate, $grant->id));
        $this->assertCount(1, $this->access->assignments($delegate));
    }

    public function test_delegation_cannot_exceed_source_expiry(): void
    {
        $source = $this->account(RoleCode::HeadOfProgram, $this->inf, 'source', CarbonImmutable::now('UTC')->addDay());
        $delegate = $this->account(RoleCode::ProgramAdmin, $this->inf, 'delegate');

        $this->expectException(ValidationException::class);
        $this->adminService->grant($this->admin, $this->context, $delegate->id, $this->inf->id, RoleCode::HeadOfProgram, CarbonImmutable::now('UTC')->addDays(2), $this->assignment($source)->id);
    }

    public function test_scope_assigned_cannot_authorize_entire_unit(): void
    {
        $pic = $this->account(RoleCode::Pic, $this->inf, 'pic');
        $assignment = $this->assignment($pic);
        $this->assertTrue(RolePermission::query()->where('role_id', $assignment->role_id)
            ->whereHas('permission', fn ($query) => $query->where('code', 'program.execute'))
            ->where('scope', PermissionScope::Assigned->value)->exists());

        $this->assertFalse($this->access->allows($pic, $assignment->id, 'program.execute', $this->inf->id));
    }

    public function test_cross_university_admin_grant_is_denied(): void
    {
        $outside = $this->organization->createUniversity('OTHER-ORG', 'Universitas Luar Uji');
        $root = $outside->units()->sole();
        $faculty = $this->organization->createUnit($outside->id, UnitType::Faculty, 'FAC', 'Fakultas Luar Uji', $root->id);
        $subject = $this->account(RoleCode::ProgramAdmin, $this->inf, 'subject');

        $this->expectException(AuthorizationException::class);
        $this->adminService->grant($this->admin, $this->context, $subject->id, $faculty->id, RoleCode::FacultyAdmin);
    }

    public function test_role_type_mismatch_and_root_escalation_are_rejected(): void
    {
        $subject = $this->account(RoleCode::ProgramAdmin, $this->inf, 'subject');

        try {
            $this->adminService->grant($this->admin, $this->context, $subject->id, $this->inf->id, RoleCode::Dean);
            $this->fail('A dean cannot be assigned to a study program.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('role', $exception->errors());
        }

        $this->expectException(ValidationException::class);
        $this->adminService->grant($this->admin, $this->context, $subject->id, $this->root->id, RoleCode::SuperAdmin);
    }

    public function test_duplicate_grant_is_rejected(): void
    {
        $subject = $this->account(RoleCode::ProgramAdmin, $this->inf, 'subject');

        $this->expectException(ValidationException::class);
        $this->adminService->grant($this->admin, $this->context, $subject->id, $this->inf->id, RoleCode::ProgramAdmin);
    }

    public function test_account_disable_blocks_workspace_and_retains_assignments(): void
    {
        $head = $this->account(RoleCode::HeadOfProgram, $this->inf, 'head');
        $assignment = $this->assignment($head);
        $this->actingAs($head)->withSession(['siprodi.assignment_id' => $assignment->id])->get('/workspace')->assertOk();

        $this->adminService->setAccountActive($this->admin, $this->context, $this->inf->id, $head->id, false);

        $this->get('/workspace')->assertForbidden();
        $this->assertNull($this->access->resolve($head, $assignment->id));
        $this->assertNotNull($assignment->fresh());
        $this->assertFalse($head->fresh()->active);
    }

    public function test_inactive_organization_denies_user_assignment(): void
    {
        $head = $this->account(RoleCode::HeadOfProgram, $this->inf, 'head');
        $assignment = $this->assignment($head);

        $this->organization->setUnitActive($this->inf->id, false);

        $this->assertNull($this->access->resolve($head, $assignment->id));
        $this->assertTrue($this->access->allows($this->admin, $this->context, 'organization.manage', $this->inf->id));
    }

    public function test_admin_workspace_renders_and_writes_audit_with_changes(): void
    {
        $this->actingAs($this->admin)->withSession(['siprodi.assignment_id' => $this->context]);
        $this->get('/workspace')->assertOk()->assertSee('Pengguna dan penugasan')->assertSee('Audit keamanan unit');
        $this->get('/workspace/units/'.$this->inf->id)->assertOk()->assertSee('Perbarui profil');
        $this->travel(1)->seconds();

        $this->post('/workspace/units/'.$this->inf->id.'/update', [
            'operation' => 'rename', 'name' => 'Informatika Revisi Uji',
        ])->assertRedirect(route('workspace.units.show', $this->inf->id));

        $this->assertSame('Informatika Revisi Uji', $this->inf->fresh()->name);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'organization.renamed',
            'actor_user_id' => $this->admin->id,
            'unit_id' => $this->inf->id,
        ]);
    }

    public function test_admin_creates_account_through_http_and_never_logs_password(): void
    {
        $this->actingAs($this->admin)->withSession(['siprodi.assignment_id' => $this->context]);
        $this->post('/workspace/accounts', [
            'unit_id' => $this->si->id,
            'role' => RoleCode::ProgramAdmin->value,
            'name' => 'Akun Uji',
            'email' => 'new@example.test',
            'password' => 'FixturePassword12',
            'password_confirmation' => 'FixturePassword12',
        ])->assertRedirect(route('workspace.index'));

        $user = User::query()->where('email', 'new@example.test')->sole();
        $this->assertTrue(Hash::check('FixturePassword12', $user->password));
        $this->assertSame($this->si->id, $this->assignment($user)->unit_id);
        $audit = AuditLog::query()->where('actor_user_id', $this->admin->id)->get()->toJson();
        $this->assertStringNotContainsString('FixturePassword12', $audit);
        $this->assertStringNotContainsString('new@example.test', $audit);
    }

    public function test_native_login_logout_clear_context_and_require_active_mandate(): void
    {
        $this->withSession(['siprodi.assignment_id' => $this->context, 'siprodi.unit_period_id' => 999]);
        $this->post('/admin/login', ['email' => $this->admin->email, 'password' => 'FixturePassword12'])->assertRedirect(route('workspace.index'))
            ->assertSessionMissing('siprodi.assignment_id')->assertSessionMissing('siprodi.unit_period_id');
        $this->assertAuthenticatedAs($this->admin);
        $this->get('/admin')->assertRedirect(route('workspace.index'));
        $this->get('/workspace')->assertOk();
        $this->post('/admin/logout')->assertRedirect(route('home'));
        $this->assertGuest();
        $this->get('/workspace')->assertRedirect(route('auth.login'));
    }

    public function test_native_login_denies_unassigned_and_throttles_failed_attempts(): void
    {
        $unassigned = User::factory()->create(['active' => true, 'password' => 'FixturePassword12']);
        $this->post('/admin/login', ['email' => $unassigned->email, 'password' => 'FixturePassword12'])->assertSessionHasErrors('email');
        $this->assertGuest();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/admin/login', ['email' => $this->admin->email, 'password' => 'WrongFixturePassword1'])->assertSessionHasErrors('email');
        }

        $this->post('/admin/login', ['email' => $this->admin->email, 'password' => 'FixturePassword12'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_failure_and_logout_audit_never_capture_credentials(): void
    {
        $this->assertFalse(Auth::attempt(['email' => 'not-found@example.test', 'password' => 'BadFixturePassword1']));
        $this->assertTrue(Auth::attempt(['email' => $this->admin->email, 'password' => 'FixturePassword12']));
        Auth::logout();

        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.failed']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.credentials_accepted', 'actor_user_id' => $this->admin->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.logout', 'actor_user_id' => $this->admin->id]);
        $audit = AuditLog::query()->get()->toJson();
        $this->assertStringNotContainsString('BadFixturePassword1', $audit);
        $this->assertStringNotContainsString('not-found@example.test', $audit);
        $this->assertStringNotContainsString('FixturePassword12', $audit);
    }

    public function test_program_admin_cannot_create_users_or_grant_roles_by_forged_post(): void
    {
        $programAdmin = $this->account(RoleCode::ProgramAdmin, $this->inf, 'program-admin');
        $assignment = $this->assignment($programAdmin);
        $this->actingAs($programAdmin)->withSession(['siprodi.assignment_id' => $assignment->id]);

        $this->post('/workspace/accounts', [
            'unit_id' => $this->inf->id,
            'role' => RoleCode::ProgramAdmin->value,
            'name' => 'Invalid Account',
            'email' => 'forged@example.test',
            'password' => 'FixturePassword12',
            'password_confirmation' => 'FixturePassword12',
        ])->assertForbidden();

        $this->post('/workspace/assignments', [
            'user_id' => $programAdmin->id,
            'unit_id' => $this->root->id,
            'role' => RoleCode::SuperAdmin->value,
        ])->assertForbidden();

        $this->post('/workspace/assignments/'.$this->context.'/revoke')->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'forged@example.test']);
        $this->assertNotNull($this->access->resolve($this->admin, $this->context));
    }

    public function test_revocation_on_inactive_unit_does_not_reappear_after_reactivation(): void
    {
        $head = $this->account(RoleCode::HeadOfProgram, $this->inf, 'head');
        $assignment = $this->assignment($head);
        $this->organization->setUnitActive($this->inf->id, false);

        $this->adminService->revoke($this->admin, $this->context, $assignment->id);
        $this->organization->setUnitActive($this->inf->id, true);

        $this->assertNull($this->access->resolve($head, $assignment->id));
        $this->assertNotNull($assignment->fresh()->revoked_at);
    }

    private function account(RoleCode $role, OrganizationalUnit $unit, string $key, ?CarbonImmutable $until = null): User
    {
        return $this->adminService->createAccount($this->admin, $this->context, $unit->id, $role, 'Akun '.$key, $key.'@example.test', 'FixturePassword12', $until);
    }

    private function assignment(User $user): UserRoleAssignment
    {
        return UserRoleAssignment::query()->where('user_id', $user->id)->sole();
    }
}
