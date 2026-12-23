<?php

namespace Database\Seeders;

use App\Enums\UnitType;
use App\Models\OrganizationalUnit;
use App\Models\University;
use App\Services\Organization\OrganizationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PilotOrganizationSeeder extends Seeder
{
    public function run(): void
    {
        $expectedDatabase = app()->environment('testing') ? 'siprodi_test' : 'siprodi';

        if (! app()->environment(['local', 'testing'])
            || DB::connection()->getDriverName() !== 'mysql'
            || DB::connection()->getDatabaseName() !== $expectedDatabase
            || ! in_array(config('database.connections.mysql.host'), ['127.0.0.1', 'localhost'], true)) {
            throw new RuntimeException('Seeder pilot hanya untuk database MySQL lokal pengembangan/pengujian SI-PRODI.');
        }

        DB::transaction(function (): void {
            $service = app(OrganizationService::class);
            $university = University::query()->where('code', 'UMBP')->lockForUpdate()->first();

            if (! $university) {
                $university = $service->createUniversity('UMBP', 'Universitas Mega Buana Palopo');
            }

            if ($university->name !== 'Universitas Mega Buana Palopo' || ! $university->active) {
                throw new RuntimeException('Data universitas pilot telah berubah; seeder tidak akan menimpanya.');
            }

            $root = $university->units()->where('code', 'UMBP')->lockForUpdate()->sole();

            if ($root->unit_type !== UnitType::University || $root->name !== $university->name || ! $root->active) {
                throw new RuntimeException('Unit akar tidak sesuai dengan konfigurasi pilot.');
            }

            $faculty = $this->ensureUnit($service, $university, $root, UnitType::Faculty, 'FIKOM', 'Fakultas Ilmu Komputer');
            $this->ensureUnit($service, $university, $faculty, UnitType::StudyProgram, 'INF', 'S1 Informatika');
            $this->ensureUnit($service, $university, $faculty, UnitType::StudyProgram, 'SI', 'S1 Sistem Informasi');
        }, 3);
    }

    private function ensureUnit(OrganizationService $service, University $university, OrganizationalUnit $parent, UnitType $type, string $code, string $name): OrganizationalUnit
    {
        $existing = $university->units()->where('code', $code)->lockForUpdate()->first();

        if (! $existing) {
            return $service->createUnit($university->id, $type, $code, $name, $parent->id);
        }

        $history = $existing->hierarchyHistory()->whereNull('valid_to')->lockForUpdate()->sole();

        if ($existing->unit_type !== $type
            || $existing->name !== $name
            || ! $existing->active
            || (int) $history->parent_unit_id !== $parent->id) {
            throw new RuntimeException('Data unit pilot telah berubah: '.$code.'. Seeder tidak akan menimpanya.');
        }

        return $existing;
    }
}
