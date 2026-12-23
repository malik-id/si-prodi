<?php

namespace App\Services\Planning;

use App\Enums\UnitType;
use App\Models\UnitPeriod;
use App\Models\User;
use App\Services\Access\AuditTrail;
use App\Services\Periods\PeriodAccess;
use App\Services\Periods\PeriodWriteGuard;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use stdClass;

class PlanningCatalog
{
    public const CATEGORIES = [
        'B01' => 'Tata Kelola dan Manajemen',
        'B02' => 'Pendidikan dan Pembelajaran',
        'B03' => 'Skripsi dan Tugas Akhir',
        'B04' => 'Kemahasiswaan',
        'B05' => 'Pengembangan SDM',
        'B06' => 'Penelitian dan Publikasi Ilmiah',
        'B07' => 'Pengabdian kepada Masyarakat',
        'B08' => 'Kerja Sama',
        'B09' => 'Sarana dan Prasarana',
        'B10' => 'Promosi',
        'B11' => 'Penjaminan Mutu dan Akreditasi',
    ];

    private const TEMPLATE_PATH = 'resources/planning/proposal-v1.json';

    public function __construct(
        private PeriodWriteGuard $guard,
        private PeriodAccess $periods,
        private AuditTrail $audit,
    ) {}

    public function initialize(User $actor, int $context, int $rootPeriodId): void
    {
        $this->guard->withinOpenPeriod($actor, $context, $rootPeriodId, 'plan.catalog.manage', function (UnitPeriod $unit) use ($actor, $context): void {
            if ($unit->unit->unit_type !== UnitType::University) {
                throw new AuthorizationException;
            }

            foreach (self::CATEGORIES as $code => $name) {
                $existing = DB::table('program_categories')->where('unit_id', $unit->unit_id)->where('code', $code)->where('version_no', 1)->first();

                if ($existing) {
                    if ($existing->name !== $name || ! $existing->active) {
                        $this->reject('Katalog bawaan berbeda; jangan menimpa versi yang telah disimpan.');
                    }

                    continue;
                }

                $id = DB::table('program_categories')->insertGetId([
                    'unit_id' => $unit->unit_id,
                    'code' => $code,
                    'name' => $name,
                    'version_no' => 1,
                    'active' => true,
                ]);
                $this->audit->planning('plan.category_created', 'program_category', $id, $actor->id, $context, $unit);
            }

            $template = DB::table('report_templates')->where('unit_id', $unit->unit_id)
                ->where('document_type', 'PROPOSAL')->where('code', 'PROPOSAL-PILOT')->first();
            $templateId = $template?->id ?? DB::table('report_templates')->insertGetId([
                'unit_id' => $unit->unit_id,
                'document_type' => 'PROPOSAL',
                'code' => 'PROPOSAL-PILOT',
                'name' => 'Template Usulan Pilot',
                'active' => true,
            ]);

            if ($template && ! $template->active) {
                $this->reject('Template pilot nonaktif.');
            }

            $contents = file_get_contents(base_path(self::TEMPLATE_PATH));
            $hash = hash('sha256', $contents);
            $version = DB::table('report_template_versions')->where('template_id', $templateId)->where('version_no', 1)->first();

            if ($version) {
                if ($version->sha256 !== $hash || $version->storage_key !== self::TEMPLATE_PATH || ! $version->active) {
                    $this->reject('Template berubah; diperlukan versi baru, bukan overwrite.');
                }

                return;
            }

            $id = DB::table('report_template_versions')->insertGetId([
                'template_id' => $templateId,
                'version_no' => 1,
                'storage_key' => self::TEMPLATE_PATH,
                'sha256' => $hash,
                'display_config' => $contents,
                'active' => true,
            ]);
            $this->audit->planning('plan.template_initialized', 'report_template_version', $id, $actor->id, $context, $unit);
        });
    }

    /** Effective mandatory institutional catalog. No local overrides in pilot. */
    public function categories(UnitPeriod $unit): Collection
    {
        $root = $this->root($unit);

        return DB::table('program_categories')->where('unit_id', $root->unit_id)
            ->whereIn('code', array_keys(self::CATEGORIES))->where('version_no', 1)
            ->where('active', true)->orderBy('code')->get();
    }

    public function template(UnitPeriod $unit): ?stdClass
    {
        $root = $this->root($unit);
        $template = DB::table('report_template_versions as v')
            ->join('report_templates as t', 't.id', '=', 'v.template_id')
            ->where('t.unit_id', $root->unit_id)->where('t.document_type', 'PROPOSAL')
            ->where('t.code', 'PROPOSAL-PILOT')->where('t.active', true)
            ->where('v.version_no', 1)->where('v.active', true)
            ->select('v.*', 't.name')->first();

        if ($template && ($template->storage_key !== self::TEMPLATE_PATH
            || $template->sha256 !== hash_file('sha256', base_path(self::TEMPLATE_PATH)))) {
            $this->reject('Integritas template pilot tidak sesuai.');
        }

        return $template;
    }

    private function root(UnitPeriod $unit): UnitPeriod
    {
        $snapshot = $unit->academicPeriod->unitPeriods()->with('unit')->get()->keyBy('id');
        $path = $this->periods->path($unit, $snapshot, $unit->academicPeriod);

        if (! $path || $path->last()->unit->unit_type !== UnitType::University) {
            throw new AuthorizationException;
        }

        return $path->last();
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['catalog' => $message]);
    }
}
