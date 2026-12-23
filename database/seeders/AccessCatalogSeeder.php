<?php

namespace Database\Seeders;

use App\Enums\PermissionScope;
use App\Enums\RoleCode;
use App\Models\Permission;
use App\Models\Role;
use App\Models\RolePermission;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AccessCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $expected = app()->environment('testing') ? 'siprodi_test' : 'siprodi';

        if (! app()->environment(['local', 'testing'])
            || DB::connection()->getDriverName() !== 'mysql'
            || DB::connection()->getDatabaseName() !== $expected
            || ! in_array(config('database.connections.mysql.host'), ['localhost', '127.0.0.1'], true)) {
            throw new RuntimeException('Katalog akses hanya dapat diinisialisasi pada MySQL lokal pengembangan.');
        }

        DB::transaction(function (): void {
            $codes = [
                'organization.read', 'organization.manage', 'role.assign', 'account.manage',
                'period.read', 'period.manage', 'period.reopen',
                'academic.read', 'academic.manage', 'academic.import', 'academic.export_sensitive', 'academic.assign_lecturer', 'academic.correct_status',
                'plan.read', 'plan.edit', 'plan.submit', 'plan.review', 'plan.decide', 'plan.revise', 'plan.catalog.manage',
                'program.execute', 'program.assign', 'program.cancel', 'program.correct', 'contribution.edit',
                'evidence.upload', 'evidence.read', 'evidence.download', 'evidence.verify', 'evidence.replace',
                'kpi.configure', 'kpi.input', 'kpi.verify', 'kpi.read',
                'evaluation.edit', 'followup.manage', 'followup.close',
                'report.read', 'report.edit', 'report.submit', 'report.review', 'report.decide', 'report.revise',
                'report.export', 'report.exception.approve', 'audit.business.read', 'audit.security.read',
            ];

            foreach ($codes as $code) {
                Permission::unguarded(fn () => Permission::query()->firstOrCreate(
                    ['code' => $code], ['description' => $code],
                ));
            }

            foreach (RoleCode::cases() as $roleCode) {
                $role = Role::unguarded(fn () => Role::query()->firstOrCreate(
                    ['code' => $roleCode->value], ['name' => $roleCode->label()],
                ));

                $scope = match ($roleCode) {
                    RoleCode::SuperAdmin, RoleCode::UniversityLeader, RoleCode::Lpm,
                    RoleCode::Dean, RoleCode::FacultyAdmin, RoleCode::FacultyQuality => PermissionScope::Descendants,
                    default => PermissionScope::Self,
                };

                $this->grant($role, 'organization.read', $scope);
                $this->grant($role, 'period.read', $scope);

                if (in_array($roleCode, [RoleCode::HeadOfProgram, RoleCode::ProgramAdmin], true)) {
                    foreach (['academic.read', 'academic.manage', 'academic.import', 'academic.assign_lecturer'] as $permission) {
                        $this->grant($role, $permission, PermissionScope::Self);
                    }
                }

                if ($roleCode === RoleCode::HeadOfProgram) {
                    $this->grant($role, 'academic.correct_status', PermissionScope::Self);
                }

                if (in_array($roleCode, [RoleCode::Dean, RoleCode::FacultyAdmin, RoleCode::FacultyQuality], true)) {
                    $this->grant($role, 'academic.read', PermissionScope::Descendants);
                }

                if ($roleCode === RoleCode::FacultyAdmin) {
                    $this->grant($role, 'academic.assign_lecturer', PermissionScope::Descendants);
                }

                if (in_array($roleCode, [RoleCode::HeadOfProgram, RoleCode::ProgramAdmin, RoleCode::Dean, RoleCode::FacultyAdmin, RoleCode::FacultyQuality], true)) {
                    $this->grant($role, 'plan.read', $scope);
                }

                if (in_array($roleCode, [RoleCode::HeadOfProgram, RoleCode::ProgramAdmin, RoleCode::Dean, RoleCode::FacultyAdmin], true)) {
                    $this->grant($role, 'plan.edit', PermissionScope::Self);
                }

                if ($roleCode === RoleCode::SuperAdmin) {
                    $this->grant($role, 'plan.catalog.manage', PermissionScope::Self);
                }

                if ($roleCode === RoleCode::HeadOfProgram) {
                    $this->grant($role, 'plan.submit', PermissionScope::Self);
                    $this->grant($role, 'plan.revise', PermissionScope::Self);
                    $this->grant($role, 'program.cancel', PermissionScope::Self);
                    $this->grant($role, 'program.correct', PermissionScope::Self);
                }

                if ($roleCode === RoleCode::Dean) {
                    $this->grant($role, 'plan.review', PermissionScope::Descendants);
                    $this->grant($role, 'plan.decide', PermissionScope::Descendants);
                    $this->grant($role, 'program.cancel', PermissionScope::Descendants);
                    $this->grant($role, 'program.correct', PermissionScope::Descendants);
                }

                if (in_array($roleCode, [RoleCode::HeadOfProgram, RoleCode::ProgramAdmin, RoleCode::Dean, RoleCode::FacultyAdmin], true)) {
                    $this->grant($role, 'program.execute', PermissionScope::Self);
                }

                if ($roleCode === RoleCode::Pic) {
                    $this->grant($role, 'program.execute', PermissionScope::Assigned);
                }

                // Conservative starter matrix. All future business permissions
                // remain ungranted until their own workflow and scope reviews.
                if ($roleCode === RoleCode::SuperAdmin) {
                    foreach (['organization.manage', 'role.assign', 'account.manage', 'period.manage', 'period.reopen', 'audit.security.read'] as $permission) {
                        $this->grant($role, $permission, PermissionScope::Descendants);
                    }
                }
            }
        }, 3);
    }

    private function grant(Role $role, string $code, PermissionScope $scope): void
    {
        $permission = Permission::query()->where('code', $code)->sole();

        RolePermission::unguarded(fn () => RolePermission::query()->firstOrCreate([
            'role_id' => $role->id,
            'permission_id' => $permission->id,
            'scope' => $scope->value,
        ]));
    }
}
