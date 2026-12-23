<?php

namespace App\Http\Controllers;

use App\Enums\PeriodStatus;
use App\Enums\UnitType;
use App\Models\AcademicPeriod;
use App\Models\UnitPeriod;
use App\Models\UserRoleAssignment;
use App\Services\Access\AccessResolver;
use App\Services\Periods\PeriodAccess;
use App\Services\Planning\PlanningAccess;
use App\Services\Planning\PlanningCatalog;
use App\Services\Planning\PlanningService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PlanningController extends Controller
{
    public function __construct(
        private AccessResolver $resolver,
        private PeriodAccess $periods,
        private PlanningCatalog $catalog,
        private PlanningAccess $access,
        private PlanningService $plans,
    ) {}

    public function index(Request $request): View
    {
        $context = $this->context($request);
        $actor = $request->user();
        $calendars = AcademicPeriod::query()->where('university_id', $context->unit->university_id)
            ->orderByDesc('start_year')->orderByDesc('start_date')->get();
        $items = collect();
        $roots = collect();

        foreach ($calendars as $calendar) {
            $items = $items->concat($this->periods->units($actor, $context->id, $calendar, 'plan.read')
                ->filter(fn (UnitPeriod $unit) => $unit->requires_proposal && $unit->unit->unit_type !== UnitType::University));
            $roots = $roots->concat($this->periods->units($actor, $context->id, $calendar, 'plan.catalog.manage')
                ->filter(fn (UnitPeriod $unit) => $unit->unit->unit_type === UnitType::University && $unit->status === PeriodStatus::Open && $calendar->status === PeriodStatus::Open));
        }

        return view('workspace.planning.index', compact('context', 'items', 'roots'));
    }

    public function catalog(Request $request, int $unitPeriod): RedirectResponse
    {
        $context = $this->context($request);
        $this->catalog->initialize($request->user(), $context->id, $unitPeriod);

        return redirect()->route('workspace.planning.index')->with('status', 'Katalog B01–B11 dan template pilot tersedia.');
    }

    public function show(Request $request, int $unitPeriod): View
    {
        $context = $this->context($request);
        $unit = $this->target($request, $context, $unitPeriod);
        $data = $this->plans->preview($request->user(), $context->id, $unit);
        $editable = $this->editable($request, $context, $unit) && (! $data['version'] || $data['version']->status === 'DRAFT');
        $categories = $this->catalog->categories($unit);
        $templateReady = $this->catalog->template($unit) !== null;

        return view('workspace.planning.show', [...$data, 'unit' => $unit, 'context' => $context, 'editable' => $editable, 'categories' => $categories, 'templateReady' => $templateReady]);
    }

    public function preview(Request $request, int $unitPeriod, ?int $version = null): View
    {
        $context = $this->context($request);
        $unit = $this->target($request, $context, $unitPeriod);
        $data = $this->plans->preview($request->user(), $context->id, $unit, $version);
        abort_unless($data['version'], 404);
        $templateConfig = $data['template'] ? json_decode($data['template']->display_config, true, 512, JSON_THROW_ON_ERROR) : [];

        return view('workspace.planning.preview', [...$data, 'unit' => $unit, 'templateConfig' => $templateConfig]);
    }

    public function create(Request $request, int $unitPeriod): RedirectResponse
    {
        $context = $this->context($request);
        $this->plans->createDraft($request->user(), $context->id, $unitPeriod);

        return $this->backTo($unitPeriod, 'Draft usulan tersedia.');
    }

    public function narrative(Request $request, int $unitPeriod, int $version): RedirectResponse
    {
        $context = $this->context($request);
        $this->plans->narrative($request->user(), $context->id, $unitPeriod, $version, $this->expected($request),
            $request->only(['background', 'objectives', 'academic_context', 'support', 'closing']));

        return $this->backTo($unitPeriod, 'Narasi usulan disimpan.');
    }

    public function program(Request $request, int $unitPeriod, ?int $program = null): View
    {
        $context = $this->context($request);
        $unit = $this->target($request, $context, $unitPeriod);
        abort_unless($this->editable($request, $context, $unit), 403);
        $data = $this->plans->preview($request->user(), $context->id, $unit);
        $version = $data['version'];
        abort_unless($version && $version->status === 'DRAFT', 403);
        $record = $program === null ? null : $data['programs']->firstWhere('work_program_id', $program);
        abort_if($program !== null && ! $record, 404);
        $categories = $this->catalog->categories($unit);
        $participants = $this->access->participants($request->user(), $context->id, $unit);
        $pics = $this->access->pics($request->user(), $context->id, $unit);

        return view('workspace.planning.program', compact('unit', 'version', 'record', 'categories', 'participants', 'pics'));
    }

    public function save(Request $request, int $unitPeriod, int $version, ?int $program = null): RedirectResponse
    {
        $context = $this->context($request);
        $input = $request->only(['code', 'category_id', 'title', 'background', 'objective', 'priority', 'planned_output', 'support_needed', 'schedules', 'targets', 'participants', 'pics']);

        if (isset($input['pics']) && is_array($input['pics'])) {
            foreach ($input['pics'] as &$row) {
                if (! is_array($row) || ! isset($row['identity']) || ! is_string($row['identity'])) {
                    continue;
                }

                $key = $row['identity'];
                unset($row['identity']);

                if ($key === '') {
                    $row['user_id'] = null;
                    $row['unit_period_id'] = null;

                    continue;
                }

                if (! preg_match('/\A([1-9][0-9]*):([1-9][0-9]*)\z/', $key, $matches)) {
                    throw ValidationException::withMessages(['pics' => 'Pilihan PIC tidak valid.']);
                }

                $row['user_id'] = $matches[1];
                $row['unit_period_id'] = $matches[2];
            }
            unset($row);
        }

        $this->plans->saveProgram($request->user(), $context->id, $unitPeriod, $version, $this->expected($request), $program, $input);

        return $this->backTo($unitPeriod, 'Program kerja draft disimpan.');
    }

    public function remove(Request $request, int $unitPeriod, int $version, int $program): RedirectResponse
    {
        $context = $this->context($request);
        $data = $request->validate(['removal_reason' => ['nullable', 'string', 'max:4000']]);
        $this->plans->removeProgram($request->user(), $context->id, $unitPeriod, $version, $this->expected($request), $program, $data['removal_reason'] ?? null);

        return $this->backTo($unitPeriod, 'Program ditandai dikeluarkan dari draft; identitas tetap tersimpan.');
    }

    private function target(Request $request, UserRoleAssignment $context, int $id): UnitPeriod
    {
        $unit = UnitPeriod::query()->where('university_id', $context->unit->university_id)->findOrFail($id);

        return $this->periods->requireUnit($request->user(), $context->id, $unit->academicPeriod, $id, 'plan.read');
    }

    private function editable(Request $request, UserRoleAssignment $context, UnitPeriod $unit): bool
    {
        $snapshot = $unit->academicPeriod->unitPeriods()->with('unit')->get()->keyBy('id');
        $chain = $this->periods->path($unit, $snapshot, $unit->academicPeriod);

        return $unit->academicPeriod->status === PeriodStatus::Open
            && $chain !== null && ! $chain->contains(fn (UnitPeriod $record) => $record->status !== PeriodStatus::Open)
            && $this->periods->units($request->user(), $context->id, $unit->academicPeriod, 'plan.edit')->contains('id', $unit->id);
    }

    private function context(Request $request): UserRoleAssignment
    {
        $id = $request->session()->get('siprodi.assignment_id');
        $context = is_int($id) ? $this->resolver->resolve($request->user(), $id) : null;
        abort_unless($context, 403, 'Pilih penugasan aktif.');

        return $context;
    }

    private function expected(Request $request): int
    {
        return (int) $request->validate(['lock_version' => ['required', 'integer', 'min:0', 'max:4294967294']])['lock_version'];
    }

    private function backTo(int $unitPeriod, string $message): RedirectResponse
    {
        return redirect()->route('workspace.planning.show', $unitPeriod)->with('status', $message);
    }
}
