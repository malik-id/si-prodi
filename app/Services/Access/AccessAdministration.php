<?php

namespace App\Services\Access;

use App\Enums\RoleCode;
use App\Enums\UnitType;
use App\Models\OrganizationalUnit;
use App\Models\Role;
use App\Models\University;
use App\Models\User;
use App\Models\UserRoleAssignment;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AccessAdministration
{
    public function __construct(private AccessResolver $access, private AuditTrail $audit) {}

    /**
     * Explicit local operator bootstrap; never a public web endpoint.
     */
    public function bootstrapAdmin(string $universityCode, string $name, string $email, string $password): User
    {
        $this->ensureDevelopment();
        $expected = app()->environment('testing') ? 'siprodi_test' : 'siprodi';

        if (DB::connection()->getDriverName() !== 'mysql'
            || DB::connection()->getDatabaseName() !== $expected
            || ! in_array(config('database.connections.mysql.host'), ['127.0.0.1', 'localhost'], true)) {
            throw new AuthorizationException('Bootstrap administrator hanya pada MySQL lokal yang ditentukan.');
        }

        $credentials = $this->validateCredentials($name, $email, $password);

        return DB::transaction(function () use ($universityCode, $credentials): User {
            $university = University::query()->where('code', strtoupper(trim($universityCode)))
                ->where('active', true)->lockForUpdate()->firstOrFail();
            $root = $university->units()->where('unit_type', UnitType::University->value)->where('active', true)->sole();
            $role = Role::query()->where('code', RoleCode::SuperAdmin->value)->sole();

            if (UserRoleAssignment::query()->where('unit_id', $root->id)->where('role_id', $role->id)->exists()) {
                $this->reject('role', 'Bootstrap administrator sudah pernah dilakukan pada universitas ini.');
            }

            $user = $this->insertUser($credentials);
            $this->insertAssignment($user, $role, $root, null, null, null);

            return $user;
        }, 3);
    }

    public function createAccount(User $actor, int $context, int $unitId, RoleCode $roleCode, string $name, string $email, string $password, ?CarbonImmutable $until = null): User
    {
        $credentials = $this->validateCredentials($name, $email, $password);

        return $this->withAdmin($actor, $context, $unitId, [], 'account.manage', function (OrganizationalUnit $unit) use ($actor, $context, $roleCode, $credentials, $until): User {
            $this->requirePermission($actor, $context, 'role.assign', $unit->id);
            $role = $this->assignableRole($roleCode, $unit);
            $user = $this->insertUser($credentials);

            $this->audit->record('account.created', 'user', $user->id, $actor->id, $unit->id);
            $this->insertAssignment($user, $role, $unit, $actor->id, $until, null);

            return $user;
        });
    }

    public function grant(User $actor, int $context, int $subjectId, int $unitId, RoleCode $roleCode, ?CarbonImmutable $until = null, ?int $delegatedFromId = null): UserRoleAssignment
    {
        // Delegation is an explicit administrator action, not a self-service
        // privilege. Recheck the source mandate after acquiring locks.
        $sourceUserId = $delegatedFromId
            ? UserRoleAssignment::query()->whereKey($delegatedFromId)->value('user_id')
            : null;
        $lockIds = [$subjectId];

        if ($sourceUserId !== null) {
            $lockIds[] = (int) $sourceUserId;
        }

        return $this->withAdmin($actor, $context, $unitId, $lockIds, 'role.assign', function (OrganizationalUnit $unit) use ($actor, $subjectId, $roleCode, $until, $delegatedFromId): UserRoleAssignment {
            $subject = $this->subjectInUniversity($subjectId, $unit->university_id);
            $role = $this->assignableRole($roleCode, $unit);

            if (! $subject->active) {
                $this->reject('user', 'Akun tidak aktif.');
            }

            if ($delegatedFromId !== null) {
                $source = UserRoleAssignment::query()->find($delegatedFromId);

                if (! $source || ! $until || $source->user_id === $subject->id
                    || $source->unit_id !== $unit->id || $source->role_id !== $role->id
                    || ! $this->access->resolve($source->user, $source->id)
                    || ($source->valid_to && $until->greaterThan($source->valid_to))) {
                    $this->reject('delegation', 'Mandat sumber tidak sah atau masa delegasi melampaui mandat.');
                }
            }

            return $this->insertAssignment($subject, $role, $unit, $actor->id, $until, $delegatedFromId);
        });
    }

    public function revoke(User $actor, int $context, int $assignmentId): void
    {
        $target = UserRoleAssignment::query()->find($assignmentId);

        if (! $target) {
            throw new AuthorizationException;
        }

        $this->withAdmin($actor, $context, $target->unit_id, [(int) $target->user_id], 'role.assign', function (OrganizationalUnit $unit) use ($actor, $assignmentId): void {
            $assignment = UserRoleAssignment::query()->where('unit_id', $unit->id)->lockForUpdate()->findOrFail($assignmentId);

            if ($assignment->role->code === RoleCode::SuperAdmin) {
                $this->reject('role', 'Perubahan administrator akar memerlukan prosedur pemulihan resmi.');
            }

            if ($assignment->revoked_at !== null) {
                return;
            }

            $assignment->forceFill(['revoked_at' => now('UTC')])->save();
            $this->audit->record('assignment.revoked', 'user_role_assignment', $assignment->id, $actor->id, $unit->id, [
                'subject_user_id' => (int) $assignment->user_id,
                'role_id' => (int) $assignment->role_id,
            ]);
        });
    }

    public function setAccountActive(User $actor, int $context, int $unitId, int $subjectId, bool $active): void
    {
        $this->withAdmin($actor, $context, $unitId, [$subjectId], 'account.manage', function (OrganizationalUnit $unit) use ($actor, $subjectId, $active): void {
            $subject = $this->subjectInUniversity($subjectId, $unit->university_id);

            // Account state is global. Never change a multi-institution
            // identity from one institution's scoped administrative context.
            if ($subject->id === $actor->id
                || UserRoleAssignment::query()->where('user_id', $subjectId)
                    ->where(fn ($query) => $query
                        ->whereHas('unit', fn ($q) => $q->where('university_id', '!=', $unit->university_id))
                        ->orWhereHas('role', fn ($q) => $q->where('code', RoleCode::SuperAdmin->value)))
                    ->exists()) {
                $this->reject('user', 'Perubahan akun ini memerlukan prosedur administrasi terpisah.');
            }

            if ($subject->active === $active) {
                return;
            }

            $subject->forceFill(['active' => $active, 'remember_token' => null])->save();

            if (! $active) {
                DB::table('sessions')->where('user_id', $subjectId)->delete();
                DB::table('password_reset_tokens')->where('email', $subject->email)->delete();
            }

            $this->audit->record('account.status_changed', 'user', $subjectId, $actor->id, $unit->id, ['active' => $active]);
        });
    }

    private function withAdmin(User $actor, int $context, int $unitId, array $subjectIds, string $permission, Closure $operation): mixed
    {
        $this->ensureDevelopment();
        $this->requirePermission($actor, $context, $permission, $unitId);

        // Ownership is immutable. Resolve only ID, then reauthorize after the
        // institution and all affected users have been locked.
        $universityId = OrganizationalUnit::query()->whereKey($unitId)->value('university_id');

        if ($universityId === null) {
            throw new AuthorizationException;
        }

        return DB::transaction(function () use ($actor, $context, $unitId, $subjectIds, $permission, $operation, $universityId): mixed {
            University::query()->lockForUpdate()->findOrFail($universityId);
            User::query()->whereIn('id', array_unique([$actor->id, ...$subjectIds]))->orderBy('id')->lockForUpdate()->get();

            $this->requirePermission($actor, $context, $permission, $unitId);
            $unit = OrganizationalUnit::query()->where('university_id', $universityId)->lockForUpdate()->findOrFail($unitId);

            return $operation($unit);
        }, 3);
    }

    private function requirePermission(User $actor, int $context, string $permission, int $unitId): void
    {
        $assignment = $this->access->resolve($actor, $context);

        if ($assignment?->role->code !== RoleCode::SuperAdmin
            || ! $this->access->allows($actor, $context, $permission, $unitId)) {
            throw new AuthorizationException;
        }
    }

    private function subjectInUniversity(int $subjectId, int $universityId): User
    {
        $subject = User::query()->find($subjectId);
        $known = UserRoleAssignment::query()->where('user_id', $subjectId)
            ->whereHas('unit', fn ($query) => $query->where('university_id', $universityId))->exists();

        if (! $subject || ! $known) {
            throw new AuthorizationException;
        }

        return $subject;
    }

    private function assignableRole(RoleCode $code, OrganizationalUnit $unit): Role
    {
        if ($code === RoleCode::SuperAdmin || ! $code->accepts($unit->unit_type) || ! $this->access->isActiveUnit($unit)) {
            $this->reject('role', 'Peran tidak sesuai tipe unit atau memerlukan prosedur administrator akar.');
        }

        return Role::query()->where('code', $code->value)->sole();
    }

    private function insertAssignment(User $user, Role $role, OrganizationalUnit $unit, ?int $actorId, ?CarbonImmutable $until, ?int $delegatedFromId): UserRoleAssignment
    {
        $now = CarbonImmutable::now('UTC');
        $until = $until?->utc();

        if ($until && $until->lessThanOrEqualTo($now)) {
            $this->reject('valid_to', 'Akhir penugasan harus setelah waktu mulai.');
        }

        // Writes are serialized by institution/user locks. Future and current
        // intervals that would overlap the requested interval are rejected.
        $overlap = UserRoleAssignment::query()
            ->where('user_id', $user->id)->where('role_id', $role->id)->where('unit_id', $unit->id)
            ->whereNull('revoked_at')
            ->where(fn ($query) => $query->whereNull('valid_to')->orWhere('valid_to', '>', $now->format('Y-m-d H:i:s.u')))
            ->when($until, fn ($query) => $query->where('valid_from', '<', $until->format('Y-m-d H:i:s.u')))
            ->lockForUpdate()->first();

        if ($overlap) {
            $this->reject('role', 'Penugasan yang sama masih berlaku atau tumpang tindih.');
        }

        $assignment = UserRoleAssignment::query()->forceCreate([
            'user_id' => $user->id,
            'role_id' => $role->id,
            'unit_id' => $unit->id,
            'delegated_from_id' => $delegatedFromId,
            'granted_by_user_id' => $actorId,
            'valid_from' => $now,
            'valid_to' => $until,
        ]);

        $this->audit->record($actorId === null ? 'assignment.bootstrapped' : 'assignment.granted', 'user_role_assignment', $assignment->id, $actorId, $unit->id, [
            'subject_user_id' => (int) $user->id,
            'role_id' => (int) $role->id,
            'delegated_from_id' => $delegatedFromId,
        ]);

        return $assignment;
    }

    private function validateCredentials(string $name, string $email, string $password): array
    {
        if (strlen($password) > 72) {
            $this->reject('password', 'Panjang password maksimum 72 byte.');
        }

        return Validator::make([
            'name' => trim($name),
            'email' => strtolower(trim($email)),
            'password' => $password,
        ], [
            'name' => ['required', 'string', 'max:191'],
            'email' => ['required', 'email', 'max:191'],
            'password' => ['required', 'string', Password::min(12)->letters()->numbers()],
        ])->validate();
    }

    private function insertUser(array $credentials): User
    {
        if (User::query()->where('email', $credentials['email'])->exists()) {
            $this->reject('email', 'Akun tidak dapat dibuat dengan identitas tersebut.');
        }

        return User::query()->forceCreate([
            'name' => $credentials['name'],
            'email' => $credentials['email'],
            'password' => $credentials['password'],
            'active' => true,
        ]);
    }

    private function ensureDevelopment(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new AuthorizationException('Administrasi akun M1b belum diaktifkan di produksi.');
        }
    }

    private function reject(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
