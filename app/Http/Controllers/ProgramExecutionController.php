<?php

namespace App\Http\Controllers;

use App\Models\AcademicPeriod;
use App\Models\UnitPeriod;
use App\Models\UserRoleAssignment;
use App\Services\Access\AccessResolver;
use App\Services\Execution\ProgramExecution;
use App\Services\Execution\RealizationAuthorization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProgramExecutionController extends Controller
{
    public function __construct(private AccessResolver $access, private ProgramExecution $execution, private RealizationAuthorization $changes) {}

    public function index(Request $request): View
    {
        $context = $this->context($request);
        $calendars = AcademicPeriod::query()->where('university_id', $context->unit->university_id)->orderByDesc('start_date')->get();
        $units = $this->execution->eligibleUnits($request->user(), $context->id, $calendars);

        return view('workspace.execution.index', compact('units'));
    }

    public function show(Request $request, int $unitPeriod): View
    {
        $context = $this->context($request);
        $unit = $this->unit($context, $unitPeriod);
        $data = $this->execution->overview($request->user(), $context->id, $unit);

        return view('workspace.execution.show', [...$data, 'unit' => $unit]);
    }

    public function detail(Request $request, int $unitPeriod, int $program): View
    {
        $context = $this->context($request);
        $unit = $this->unit($context, $unitPeriod);
        $data = $this->execution->detail($request->user(), $context->id, $unit, $program);

        $changes = $this->changes->workspace($request->user(), $context->id, $unit, $data['row'], $data['blocked']);

        return view('workspace.execution.detail', [...$data, ...$changes, 'unit' => $unit]);
    }

    public function record(Request $request, int $unitPeriod, int $program): RedirectResponse
    {
        $context = $this->context($request);
        $this->unit($context, $unitPeriod);
        $version = $request->validate([
            'program_version_id' => ['required', 'integer', 'min:1'],
            'sequence_no' => ['required', 'integer', 'min:0', 'max:4294967294'],
        ]);
        $this->execution->record($request->user(), $context->id, $unitPeriod, $program, (int) $version['program_version_id'], (int) $version['sequence_no'],
            $request->only(['action', 'actual_date', 'progress', 'result', 'output', 'obstacle', 'follow_up', 'reason', 'resume_on']));

        return redirect()->route('workspace.execution.detail', [$unitPeriod, $program])->with('status', 'Catatan realisasi ditambahkan; riwayat sebelumnya tetap tersimpan.');
    }

    public function requestChange(Request $request, int $unitPeriod, int $program): RedirectResponse
    {
        $context = $this->context($request);
        $this->unit($context, $unitPeriod);
        $data = $request->validate([
            'program_version_id' => ['required', 'integer', 'min:1'],
            'sequence_no' => ['required', 'integer', 'min:0', 'max:4294967294'],
            'change_action' => ['required', 'in:CANCEL,REACTIVATE,CORRECT'],
            'change_reason' => ['required', 'string', 'min:3', 'max:4000'],
        ]);
        $this->changes->request($request->user(), $context->id, $unitPeriod, $program, (int) $data['program_version_id'], (int) $data['sequence_no'],
            $data['change_action'], $data['change_reason'], $request->only(['actual_date', 'progress', 'result', 'output', 'obstacle', 'follow_up']));

        return redirect()->route('workspace.execution.detail', [$unitPeriod, $program])->with('status', 'Permohonan tercatat; aktual belum berubah.');
    }

    public function decideChange(Request $request, int $unitPeriod, int $program, int $authorization): RedirectResponse
    {
        $context = $this->context($request);
        $this->unit($context, $unitPeriod);
        $data = $request->validate([
            'decision' => ['required', 'in:authorize,reject'],
            'note' => ['required', 'string', 'min:3', 'max:4000'],
        ]);
        $this->changes->decide($request->user(), $context->id, $unitPeriod, $program, $authorization, $data['decision'] === 'authorize', $data['note']);

        return redirect()->route('workspace.execution.detail', [$unitPeriod, $program])->with('status', 'Keputusan otorisasi tercatat.');
    }

    private function unit(UserRoleAssignment $context, int $id): UnitPeriod
    {
        return UnitPeriod::query()->where('university_id', $context->unit->university_id)->findOrFail($id);
    }

    private function context(Request $request): UserRoleAssignment
    {
        $id = $request->session()->get('siprodi.assignment_id');
        $context = is_int($id) ? $this->access->resolve($request->user(), $id) : null;
        abort_unless($context, 403, 'Pilih penugasan aktif.');

        return $context;
    }
}
