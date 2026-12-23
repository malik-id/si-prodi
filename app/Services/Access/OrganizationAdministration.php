<?php

namespace App\Services\Access;

use App\Enums\UnitType;
use App\Models\OrganizationalUnit;
use App\Models\University;
use App\Models\User;
use App\Services\Organization\OrganizationService;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class OrganizationAdministration
{
    public function __construct(private AccessResolver $access, private OrganizationService $organization, private AuditTrail $audit) {}

    public function createUnit(User $actor, int $context, int $parentId, UnitType $type, string $code, string $name): OrganizationalUnit
    {
        return $this->withPermission($actor, $context, $parentId, function (OrganizationalUnit $parent) use ($actor, $type, $code, $name): OrganizationalUnit {
            $unit = $this->organization->createUnit($parent->university_id, $type, $code, $name, $parent->id);
            $this->audit->record('organization.created', 'organizational_unit', $unit->id, $actor->id, $unit->id, ['parent_id' => (int) $parent->id]);

            return $unit;
        });
    }

    public function rename(User $actor, int $context, int $unitId, string $name): void
    {
        $this->withPermission($actor, $context, $unitId, function (OrganizationalUnit $unit) use ($actor, $name): void {
            $updated = $this->organization->renameUnit($unit->id, $name);
            $this->audit->record('organization.renamed', 'organizational_unit', $updated->id, $actor->id, $updated->id);
        });
    }

    public function setActive(User $actor, int $context, int $unitId, bool $active): void
    {
        $this->withPermission($actor, $context, $unitId, function (OrganizationalUnit $unit) use ($actor, $active): void {
            $this->organization->setUnitActive($unit->id, $active);
            $this->audit->record('organization.status_changed', 'organizational_unit', $unit->id, $actor->id, $unit->id, ['active' => $active]);
        });
    }

    public function move(User $actor, int $context, int $unitId, int $parentId): void
    {
        $this->withPermission($actor, $context, $unitId, function (OrganizationalUnit $unit) use ($actor, $context, $parentId): void {
            if (! $this->access->allows($actor, $context, 'organization.manage', $parentId)) {
                throw new AuthorizationException;
            }

            $history = $this->organization->moveStudyProgram($unit->id, $parentId);
            $this->audit->record('organization.moved', 'unit_hierarchy_history', $history->id, $actor->id, $unit->id, ['parent_id' => $parentId]);
        });
    }

    public function replaceProfile(User $actor, int $context, int $unitId, array $profile): void
    {
        $this->withPermission($actor, $context, $unitId, function (OrganizationalUnit $unit) use ($actor, $profile): void {
            $version = $this->organization->replaceProfile($unit->id, $profile);
            $this->audit->record('organization.profile_version', 'unit_profile_version', $version->id, $actor->id, $unit->id, ['version_no' => $version->version_no]);
        });
    }

    public function appointOfficial(User $actor, int $context, int $unitId, string $position, string $name): void
    {
        $this->withPermission($actor, $context, $unitId, function (OrganizationalUnit $unit) use ($actor, $position, $name): void {
            $official = $this->organization->appointOfficial($unit->id, $position, $name);
            $this->audit->record('organization.official_appointed', 'unit_official', $official->id, $actor->id, $unit->id);
        });
    }

    public function endOfficial(User $actor, int $context, int $unitId, string $position): void
    {
        $this->withPermission($actor, $context, $unitId, function (OrganizationalUnit $unit) use ($actor, $position): void {
            $this->organization->endOfficial($unit->id, $position);
            $this->audit->record('organization.official_ended', 'organizational_unit', $unit->id, $actor->id, $unit->id);
        });
    }

    private function withPermission(User $actor, int $context, int $unitId, Closure $operation): mixed
    {
        if (! app()->environment(['local', 'testing'])
            || ! $this->access->allows($actor, $context, 'organization.manage', $unitId)) {
            throw new AuthorizationException;
        }

        $universityId = OrganizationalUnit::query()->whereKey($unitId)->value('university_id');

        if ($universityId === null) {
            throw new AuthorizationException;
        }

        return DB::transaction(function () use ($actor, $context, $unitId, $operation, $universityId): mixed {
            University::query()->lockForUpdate()->findOrFail($universityId);
            User::query()->lockForUpdate()->findOrFail($actor->id);

            if (! $this->access->allows($actor, $context, 'organization.manage', $unitId)) {
                throw new AuthorizationException;
            }

            return $operation(OrganizationalUnit::query()->lockForUpdate()->findOrFail($unitId));
        }, 3);
    }
}
