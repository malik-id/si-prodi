<?php

namespace App\Services\Organization;

use App\Enums\UnitType;
use App\Models\OrganizationalUnit;
use App\Models\UnitHierarchyHistory;
use App\Models\UnitOfficial;
use App\Models\UnitProfileVersion;
use App\Models\University;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Internal M1a service. No HTTP or Filament mutation entry points yet.
 * M1b must add actor-aware policies and audit in the same transaction
 * before lifting this development-only restriction.
 */
class OrganizationService
{
    public function createUniversity(string $code, string $name): University
    {
        $this->ensureDevelopment();
        $code = $this->validatedCode($code);
        $name = $this->validatedName($name);

        return DB::transaction(function () use ($code, $name): University {
            if (University::query()->where('code', $code)->exists()) {
                $this->reject('code', 'Kode universitas sudah digunakan.');
            }

            $university = University::query()->forceCreate([
                'code' => $code,
                'name' => $name,
                'active' => true,
            ]);

            $this->insertUnit($university, UnitType::University, $code, $name, null);

            return $university;
        }, 3);
    }

    public function createUnit(int $universityId, UnitType $type, string $code, string $name, int $parentId): OrganizationalUnit
    {
        $this->ensureDevelopment();
        $code = $this->validatedCode($code);
        $name = $this->validatedName($name);

        return DB::transaction(function () use ($universityId, $type, $code, $name, $parentId): OrganizationalUnit {
            $university = $this->lockUniversity($universityId);
            $parent = $this->validatedParent($university, $type, $parentId);

            if ($university->units()->where('code', $code)->exists()) {
                $this->reject('code', 'Kode unit sudah digunakan pada universitas ini.');
            }

            return $this->insertUnit($university, $type, $code, $name, $parent);
        }, 3);
    }

    public function renameUnit(int $unitId, string $name): OrganizationalUnit
    {
        $this->ensureDevelopment();
        $name = $this->validatedName($name);

        return $this->withUnit($unitId, function (University $university, OrganizationalUnit $unit) use ($name): OrganizationalUnit {
            if ($unit->name === $name) {
                return $unit;
            }

            $profile = $this->currentProfile($unit);
            $now = now('UTC');
            $unit->forceFill(['name' => $name])->save();

            if ($unit->unit_type === UnitType::University) {
                $university->forceFill(['name' => $name])->save();
            }

            $this->appendProfile($unit, $profile->profile_json, $now);

            return $unit;
        });
    }

    public function moveStudyProgram(int $unitId, int $parentId): UnitHierarchyHistory
    {
        return $this->withUnit($unitId, function (University $university, OrganizationalUnit $unit) use ($parentId): UnitHierarchyHistory {
            if ($unit->unit_type !== UnitType::StudyProgram || ! $unit->active) {
                $this->reject('unit', 'Hanya program studi aktif yang dapat dipindahkan.');
            }

            $parent = $this->validatedParent($university, $unit->unit_type, $parentId);
            $current = $unit->hierarchyHistory()->whereNull('valid_to')->lockForUpdate()->sole();

            if ((int) $current->parent_unit_id === $parent->id) {
                return $current;
            }

            $now = now('UTC');
            $this->closeInterval($current, $now);

            return UnitHierarchyHistory::query()->forceCreate([
                'university_id' => $university->id,
                'unit_id' => $unit->id,
                'parent_unit_id' => $parent->id,
                'valid_from' => $now,
            ]);
        });
    }

    public function setUnitActive(int $unitId, bool $active): OrganizationalUnit
    {
        return $this->withUnit($unitId, function (University $university, OrganizationalUnit $unit) use ($active): OrganizationalUnit {
            if ($unit->active === $active) {
                return $unit;
            }

            if ($unit->unit_type === UnitType::University) {
                $this->reject('unit', 'Perubahan status universitas belum tersedia pada M1a.');
            }

            if ($active) {
                $history = $unit->hierarchyHistory()->whereNull('valid_to')->lockForUpdate()->sole();
                $this->validatedParent($university, $unit->unit_type, (int) $history->parent_unit_id);
            } elseif (UnitHierarchyHistory::query()
                ->join('organizational_units as child', 'child.id', '=', 'unit_hierarchy_history.unit_id')
                ->where('unit_hierarchy_history.parent_unit_id', $unit->id)
                ->whereNull('unit_hierarchy_history.valid_to')
                ->where('child.active', true)
                ->lockForUpdate()
                ->first(['unit_hierarchy_history.id'])) {
                $this->reject('unit', 'Nonaktifkan atau pindahkan unit anak yang aktif terlebih dahulu.');
            }

            $unit->forceFill(['active' => $active])->save();

            return $unit;
        });
    }

    /**
     * Replace editable profile data. Identity is set by the server.
     * Logo upload is deferred until private storage authorization is complete.
     */
    public function replaceProfile(int $unitId, array $profile): UnitProfileVersion
    {
        $this->ensureDevelopment();
        $data = Validator::make(['profile' => $profile], [
            'profile' => ['present', 'array:address,email,website,vision,mission,goals,objectives'],
            'profile.address' => ['nullable', 'string', 'max:1000'],
            'profile.email' => ['nullable', 'email', 'max:191'],
            'profile.website' => ['nullable', 'url:http,https', 'max:191'],
            'profile.vision' => ['nullable', 'string', 'max:10000'],
            'profile.mission' => ['sometimes', 'array', 'max:50'],
            'profile.mission.*' => ['required', 'string', 'max:2000'],
            'profile.goals' => ['sometimes', 'array', 'max:50'],
            'profile.goals.*' => ['required', 'string', 'max:2000'],
            'profile.objectives' => ['sometimes', 'array', 'max:50'],
            'profile.objectives.*' => ['required', 'string', 'max:2000'],
        ])->validate()['profile'];

        return $this->withUnit($unitId, function (University $university, OrganizationalUnit $unit) use ($data): UnitProfileVersion {
            return $this->appendProfile($unit, $data, now('UTC'));
        });
    }

    public function appointOfficial(int $unitId, string $position, string $displayName, ?int $userId = null, ?string $identifier = null): UnitOfficial
    {
        $this->ensureDevelopment();
        $position = $this->validatedCode($position);
        $displayName = $this->validatedName($displayName);
        Validator::make(['user_id' => $userId, 'identifier' => $identifier], [
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'identifier' => ['nullable', 'string', 'max:191'],
        ])->validate();

        return $this->withUnit($unitId, function (University $university, OrganizationalUnit $unit) use ($position, $displayName, $userId, $identifier): UnitOfficial {
            if (! $unit->active) {
                $this->reject('unit', 'Unit tidak aktif.');
            }

            $latest = $unit->officials()->where('position_code', $position)
                ->orderByDesc('valid_from')->lockForUpdate()->first();
            $now = now('UTC');

            if ($latest && $latest->valid_to && $now->lessThan($latest->valid_to)) {
                $this->reject('valid_from', 'Waktu jabatan baru tidak boleh tumpang tindih.');
            }

            $current = $latest && $latest->valid_to === null ? $latest : null;

            if ($current) {
                if ($current->display_name === $displayName
                    && $current->user_id === $userId
                    && $current->identifier === $identifier) {
                    return $current;
                }
                $this->closeInterval($current, $now);
            }

            // An official record is descriptive and never grants a role.
            return UnitOfficial::query()->forceCreate([
                'unit_id' => $unit->id,
                'position_code' => $position,
                'display_name' => $displayName,
                'user_id' => $userId,
                'identifier' => $identifier,
                'valid_from' => $now,
            ]);
        });
    }

    public function endOfficial(int $unitId, string $position): void
    {
        $this->ensureDevelopment();
        $position = $this->validatedCode($position);

        $this->withUnit($unitId, function (University $university, OrganizationalUnit $unit) use ($position): void {
            $current = $unit->officials()->where('position_code', $position)->whereNull('valid_to')->lockForUpdate()->first();
            if (! $current) {
                $this->reject('position', 'Tidak ada pejabat aktif pada jabatan tersebut.');
            }

            $this->closeInterval($current, now('UTC'));
        });
    }

    private function insertUnit(University $university, UnitType $type, string $code, string $name, ?OrganizationalUnit $parent): OrganizationalUnit
    {
        $now = now('UTC');
        $unit = OrganizationalUnit::query()->forceCreate([
            'university_id' => $university->id,
            'unit_type' => $type,
            'code' => $code,
            'name' => $name,
            'active' => true,
        ]);

        if ($parent) {
            UnitHierarchyHistory::query()->forceCreate([
                'university_id' => $university->id,
                'unit_id' => $unit->id,
                'parent_unit_id' => $parent->id,
                'valid_from' => $now,
            ]);
        }

        $this->appendProfile($unit, [], $now);

        return $unit;
    }

    private function appendProfile(OrganizationalUnit $unit, array $profile, CarbonInterface $now): UnitProfileVersion
    {
        $current = $unit->profileVersions()->whereNull('valid_to')->lockForUpdate()->first();
        $profile['name'] = $unit->name;
        $profile['code'] = $unit->code;

        if ($current && $current->profile_json == $profile) {
            return $current;
        }

        if ($current) {
            $this->closeInterval($current, $now);
        }

        return UnitProfileVersion::query()->forceCreate([
            'unit_id' => $unit->id,
            'version_no' => (int) ($current?->version_no ?? 0) + 1,
            'profile_json' => $profile,
            'logo_storage_key' => $current?->logo_storage_key,
            'valid_from' => $now,
        ]);
    }

    private function currentProfile(OrganizationalUnit $unit): UnitProfileVersion
    {
        return $unit->profileVersions()->whereNull('valid_to')->lockForUpdate()->sole();
    }

    private function closeInterval(Model $record, CarbonInterface $now): void
    {
        if ($now->lessThanOrEqualTo($record->valid_from)) {
            $this->reject('valid_from', 'Waktu perubahan harus setelah awal interval sebelumnya.');
        }

        $record->forceFill(['valid_to' => $now])->save();
    }

    private function withUnit(int $unitId, Closure $operation): mixed
    {
        $this->ensureDevelopment();

        // University ownership is immutable. Resolve it before acquiring locks;
        // within the transaction, all writes use the university -> unit order.
        $universityId = OrganizationalUnit::query()->findOrFail($unitId)->university_id;

        return DB::transaction(function () use ($unitId, $operation, $universityId): mixed {
            $university = $this->lockUniversity((int) $universityId);
            $unit = $university->units()->lockForUpdate()->findOrFail($unitId);

            return $operation($university, $unit);
        }, 3);
    }

    private function lockUniversity(int $universityId): University
    {
        $university = University::query()->lockForUpdate()->findOrFail($universityId);

        if (! $university->active) {
            $this->reject('university', 'Universitas tidak aktif.');
        }

        return $university;
    }

    private function validatedParent(University $university, UnitType $type, int $parentId): OrganizationalUnit
    {
        $parent = $university->units()->whereKey($parentId)->lockForUpdate()->first();

        if ($type->parentType() === null || ! $parent || ! $parent->active || $parent->unit_type !== $type->parentType()) {
            $this->reject('parent', 'Unit induk tidak valid, tidak aktif, atau berbeda universitas.');
        }

        return $parent;
    }

    private function validatedCode(string $code): string
    {
        $code = strtoupper(trim($code));

        return Validator::make(['code' => $code], [
            'code' => ['required', 'string', 'max:191', 'regex:/\A[A-Z0-9][A-Z0-9_-]*\z/'],
        ])->validate()['code'];
    }

    private function validatedName(string $name): string
    {
        return Validator::make(['name' => trim($name)], [
            'name' => ['required', 'string', 'max:191'],
        ])->validate()['name'];
    }

    private function ensureDevelopment(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->reject('environment', 'Layanan organisasi M1a belum diizinkan di lingkungan produksi.');
        }
    }

    private function reject(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
