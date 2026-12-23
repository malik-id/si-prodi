<?php

namespace Tests\Feature;

use App\Enums\UnitType;
use App\Models\OrganizationalUnit;
use App\Models\UnitHierarchyHistory;
use App\Models\UnitProfileVersion;
use App\Models\University;
use App\Models\User;
use App\Services\Organization\OrganizationService;
use Carbon\CarbonImmutable;
use Database\Seeders\PilotOrganizationSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class OrganizationTest extends TestCase
{
    private OrganizationService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('siprodi_test', DB::connection()->getDatabaseName());
        $this->assertSame('siprodi_test', DB::selectOne('SELECT DATABASE() AS database_name')->database_name);

        DB::beginTransaction();
        $this->service = app(OrganizationService::class);
    }

    protected function tearDown(): void
    {
        $this->travelBack();

        if (DB::transactionLevel() > 0) {
            DB::rollBack(0);
        }

        parent::tearDown();
    }

    public function test_pilot_seeder_is_idempotent_and_creates_no_users(): void
    {
        $usersBefore = User::query()->count();

        $this->seed(PilotOrganizationSeeder::class);
        $this->seed(PilotOrganizationSeeder::class);

        $university = University::query()->where('code', 'UMBP')->sole();
        $units = $university->units()->get()->keyBy('code');

        $this->assertCount(4, $units);
        $this->assertSame(UnitType::University, $units['UMBP']->unit_type);
        $this->assertSame($units['UMBP']->id, $units['FIKOM']->parentAt(now('UTC'))?->id);
        $this->assertSame($units['FIKOM']->id, $units['INF']->parentAt(now('UTC'))?->id);
        $this->assertSame($units['FIKOM']->id, $units['SI']->parentAt(now('UTC'))?->id);
        $this->assertSame(3, UnitHierarchyHistory::query()->where('university_id', $university->id)->count());
        $this->assertSame(4, UnitProfileVersion::query()->whereIn('unit_id', $units->pluck('id'))->count());
        $this->assertSame($usersBefore, User::query()->count());
    }

    public function test_pilot_seeder_does_not_overwrite_a_modified_unit(): void
    {
        $this->seed(PilotOrganizationSeeder::class);
        $university = University::query()->where('code', 'UMBP')->sole();
        $faculty = $university->units()->where('code', 'FIKOM')->sole();

        $this->travel(1)->seconds();
        $this->service->renameUnit($faculty->id, 'Fakultas Uji Perubahan');

        try {
            $this->seed(PilotOrganizationSeeder::class);
            $this->fail('Seeder must reject changed pilot data.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('Seeder tidak akan menimpanya', $exception->getMessage());
        }

        $this->assertSame('Fakultas Uji Perubahan', $faculty->fresh()->name);
    }

    public function test_new_faculty_and_program_can_be_created_without_hardcoded_units(): void
    {
        [$university, $root, $faculty] = $this->fixture('ORG-A');

        $program = $this->service->createUnit($university->id, UnitType::StudyProgram, 'new-program', 'Program Studi Uji', $faculty->id);

        $this->assertSame('NEW-PROGRAM', $program->code);
        $this->assertSame(UnitType::StudyProgram, $program->unit_type);
        $this->assertSame($faculty->id, $program->parentAt(now('UTC'))?->id);
        $this->assertNull($root->parentAt(now('UTC')));
        $this->assertSame('Program Studi Uji', $program->profileVersions()->sole()->profile_json['name']);
    }

    public function test_duplicate_unit_code_in_same_university_is_rejected(): void
    {
        [$university, $root] = $this->fixture('ORG-A');

        $this->expectException(ValidationException::class);
        $this->service->createUnit($university->id, UnitType::Faculty, 'FAC', 'Fakultas Duplikat', $root->id);
    }

    public function test_program_cannot_have_a_university_root_as_parent(): void
    {
        [$university, $root] = $this->fixture('ORG-A');

        $this->expectException(ValidationException::class);
        $this->service->createUnit($university->id, UnitType::StudyProgram, 'BAD', 'Program Uji', $root->id);
    }

    public function test_parent_cannot_be_from_another_university(): void
    {
        [$university] = $this->fixture('ORG-A');
        [, , $otherFaculty] = $this->fixture('ORG-B');

        $this->expectException(ValidationException::class);
        $this->service->createUnit($university->id, UnitType::StudyProgram, 'BAD', 'Program Uji', $otherFaculty->id);
    }

    public function test_program_move_preserves_exclusive_history_boundary(): void
    {
        $start = CarbonImmutable::parse('2026-12-23 00:00:00.123456', 'UTC');
        $this->travelTo($start);

        [$university, $root, $faculty] = $this->fixture('ORG-A');
        $otherFaculty = $this->service->createUnit($university->id, UnitType::Faculty, 'FAC-B', 'Fakultas Uji B', $root->id);
        $program = $this->service->createUnit($university->id, UnitType::StudyProgram, 'PROG', 'Program Uji', $faculty->id);
        $moveAt = $start->addSecond();

        $this->travelTo($moveAt);
        $history = $this->service->moveStudyProgram($program->id, $otherFaculty->id);
        $again = $this->service->moveStudyProgram($program->id, $otherFaculty->id);

        $this->assertSame($history->id, $again->id);
        $this->assertSame(2, $program->hierarchyHistory()->count());
        $this->assertSame(1, $program->hierarchyHistory()->whereNull('valid_to')->count());
        $this->assertSame($faculty->id, $program->parentAt($moveAt->subMicrosecond())?->id);
        $this->assertSame($otherFaculty->id, $program->parentAt($moveAt)?->id);
        $this->assertEquals($moveAt, $program->hierarchyHistory()->whereNotNull('valid_to')->sole()->valid_to);
    }

    public function test_move_to_another_university_is_rejected(): void
    {
        [$university, , $faculty] = $this->fixture('ORG-A');
        [, , $otherFaculty] = $this->fixture('ORG-B');
        $program = $this->service->createUnit($university->id, UnitType::StudyProgram, 'PROG', 'Program Uji', $faculty->id);

        $this->expectException(ValidationException::class);
        $this->service->moveStudyProgram($program->id, $otherFaculty->id);
    }

    public function test_faculty_with_active_child_cannot_be_deactivated(): void
    {
        [$university, , $faculty] = $this->fixture('ORG-A');
        $this->service->createUnit($university->id, UnitType::StudyProgram, 'PROG', 'Program Uji', $faculty->id);

        $this->expectException(ValidationException::class);
        $this->service->setUnitActive($faculty->id, false);
    }

    public function test_reactivation_requires_an_active_parent(): void
    {
        [$university, , $faculty] = $this->fixture('ORG-A');
        $program = $this->service->createUnit($university->id, UnitType::StudyProgram, 'PROG', 'Program Uji', $faculty->id);

        $this->service->setUnitActive($program->id, false);
        $this->service->setUnitActive($faculty->id, false);

        $this->assertFalse($program->fresh()->active);
        $this->assertSame(1, $program->hierarchyHistory()->count());

        $this->expectException(ValidationException::class);
        $this->service->setUnitActive($program->id, true);
    }

    public function test_profile_and_name_changes_preserve_previous_versions(): void
    {
        $start = CarbonImmutable::parse('2026-12-23 01:00:00.123456', 'UTC');
        $this->travelTo($start);

        [, , $faculty] = $this->fixture('ORG-A');
        $profileAt = $start->addSecond();
        $renameAt = $start->addSeconds(2);
        $data = ['vision' => 'Visi simulasi', 'mission' => ['Misi simulasi']];

        $this->travelTo($profileAt);
        $version = $this->service->replaceProfile($faculty->id, $data);
        $this->assertSame(2, $version->version_no);
        $this->assertSame($version->id, $this->service->replaceProfile($faculty->id, $data)->id);

        $this->travelTo($renameAt);
        $this->service->renameUnit($faculty->id, 'Fakultas Uji Baru');

        $versions = $faculty->profileVersions()->orderBy('version_no')->get();

        $this->assertCount(3, $versions);
        $this->assertSame('Fakultas Uji', $versions[0]->profile_json['name']);
        $this->assertEquals($profileAt, $versions[0]->valid_to);
        $this->assertSame('Fakultas Uji', $versions[1]->profile_json['name']);
        $this->assertEquals($renameAt, $versions[1]->valid_to);
        $this->assertSame('Fakultas Uji Baru', $versions[2]->profile_json['name']);
        $this->assertSame('Visi simulasi', $versions[2]->profile_json['vision']);
        $this->assertNull($versions[2]->valid_to);
    }

    public function test_profile_input_cannot_override_identity_or_logo_storage(): void
    {
        [, , $faculty] = $this->fixture('ORG-A');

        $this->expectException(ValidationException::class);
        $this->service->replaceProfile($faculty->id, ['code' => 'BAD', 'logo_storage_key' => 'untrusted']);
    }

    public function test_official_replacement_and_end_preserve_history(): void
    {
        $start = CarbonImmutable::parse('2026-12-23 02:00:00.123456', 'UTC');
        $this->travelTo($start);
        [, , $faculty] = $this->fixture('ORG-A');

        $first = $this->service->appointOfficial($faculty->id, 'DEAN', 'Pejabat Simulasi A');
        $this->assertSame($first->id, $this->service->appointOfficial($faculty->id, 'DEAN', 'Pejabat Simulasi A')->id);

        $this->travelTo($start->addSecond());
        $second = $this->service->appointOfficial($faculty->id, 'DEAN', 'Pejabat Simulasi B');

        $this->assertEquals($start->addSecond(), $first->fresh()->valid_to);
        $this->assertNull($second->user_id);
        $this->assertSame(1, $faculty->officials()->whereNull('valid_to')->count());

        $this->travelTo($start->addSeconds(2));
        $this->service->endOfficial($faculty->id, 'DEAN');

        $this->assertEquals($start->addSeconds(2), $second->fresh()->valid_to);
        $this->assertSame(0, $faculty->officials()->whereNull('valid_to')->count());
        $this->assertSame(2, $faculty->officials()->count());
    }

    public function test_mysql_prevents_second_university_root(): void
    {
        [$university] = $this->fixture('ORG-A');

        $this->expectException(QueryException::class);
        OrganizationalUnit::query()->forceCreate([
            'university_id' => $university->id,
            'unit_type' => UnitType::University,
            'code' => 'ROOT-2',
            'name' => 'Akar Duplikat',
            'active' => true,
        ]);
    }

    public function test_mysql_prevents_second_open_hierarchy_interval(): void
    {
        [$university, $root, $faculty] = $this->fixture('ORG-A');

        $this->expectException(QueryException::class);
        UnitHierarchyHistory::query()->forceCreate([
            'university_id' => $university->id,
            'unit_id' => $faculty->id,
            'parent_unit_id' => $root->id,
            'valid_from' => now('UTC')->addSecond(),
        ]);
    }

    public function test_mysql_composite_fk_blocks_cross_university_hierarchy(): void
    {
        [$university] = $this->fixture('ORG-A');
        [, , $otherFaculty] = $this->fixture('ORG-B');

        $orphan = OrganizationalUnit::query()->forceCreate([
            'university_id' => $university->id,
            'unit_type' => UnitType::StudyProgram,
            'code' => 'ORPHAN',
            'name' => 'Fixture FK',
            'active' => true,
        ]);

        $this->expectException(QueryException::class);
        UnitHierarchyHistory::query()->forceCreate([
            'university_id' => $university->id,
            'unit_id' => $orphan->id,
            'parent_unit_id' => $otherFaculty->id,
            'valid_from' => now('UTC'),
        ]);
    }

    public function test_organization_service_is_blocked_outside_development(): void
    {
        $this->app->instance('env', 'production');

        try {
            $this->expectException(ValidationException::class);
            $this->service->createUniversity('PROD', 'Tidak boleh dibuat');
        } finally {
            $this->app->instance('env', 'testing');
        }
    }

    public function test_read_only_tree_command_displays_the_pilot(): void
    {
        $this->seed(PilotOrganizationSeeder::class);

        $this->artisan('organization:tree', ['code' => 'UMBP'])
            ->expectsOutput('Universitas Mega Buana Palopo')
            ->assertSuccessful();
    }

    private function fixture(string $code): array
    {
        $university = $this->service->createUniversity($code, 'Universitas Uji');
        $root = $university->units()->where('unit_type', UnitType::University->value)->sole();
        $faculty = $this->service->createUnit($university->id, UnitType::Faculty, 'FAC', 'Fakultas Uji', $root->id);

        return [$university, $root, $faculty];
    }
}
