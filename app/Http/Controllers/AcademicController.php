<?php

namespace App\Http\Controllers;

use App\Enums\AcademicImportDataset;
use App\Enums\EntryPath;
use App\Enums\StudentStatus;
use App\Models\AcademicPeriod;
use App\Models\Curriculum;
use App\Models\CurriculumCohort;
use App\Models\CurriculumCourse;
use App\Models\ImportBatch;
use App\Models\ImportRow;
use App\Models\Lecturer;
use App\Models\LecturerAssignment;
use App\Models\StudentSemesterRecord;
use App\Models\StudentStatusCorrection;
use App\Models\UnitPeriod;
use App\Models\UserRoleAssignment;
use App\Services\Academic\AcademicAdministration;
use App\Services\Academic\AcademicImport;
use App\Services\Academic\AcademicReadService;
use App\Services\Academic\ImportRetention;
use App\Services\Academic\StudentStatusCorrectionService;
use App\Services\Academic\StudentStatusHistory;
use App\Services\Access\AccessResolver;
use App\Services\Periods\PeriodAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AcademicController extends Controller
{
    public function __construct(
        private AccessResolver $resolver,
        private PeriodAccess $periods,
        private AcademicReadService $read,
        private AcademicAdministration $admin,
        private AcademicImport $imports,
        private ImportRetention $retention,
        private StudentStatusHistory $history,
        private StudentStatusCorrectionService $corrections,
    ) {}

    public function index(Request $request): View
    {
        $context = $this->context($request);
        $actor = $request->user();
        $calendars = AcademicPeriod::query()->where('university_id', $context->unit->university_id)
            ->orderByDesc('start_year')->orderByDesc('start_date')->get();
        $items = collect();

        foreach ($calendars as $calendar) {
            foreach ($this->periods->units($actor, $context->id, $calendar, 'academic.read') as $unit) {
                $items->push(['period' => $calendar, 'unit' => $unit]);
            }
        }

        return view('workspace.academic.index', compact('context', 'items'));
    }

    public function show(Request $request, int $unitPeriod): View
    {
        $context = $this->context($request);
        $actor = $request->user();
        $unit = $this->target($request, $context, $unitPeriod);
        $cutoff = now('UTC');
        $summary = $this->read->summary($actor, $context->id, $unit->academicPeriod, $unit->id, $cutoff);
        $detailed = $this->read->detailed($actor, $context->id, $unit);
        $canManage = $detailed && $this->permitted($request, $context, $unit, 'academic.manage');
        $canImport = $canManage && $this->permitted($request, $context, $unit, 'academic.import');
        $canCorrect = $canManage && $this->permitted($request, $context, $unit, 'academic.correct_status');
        $canAssign = $this->permitted($request, $context, $unit, 'academic.assign_lecturer');
        $snapshot = $unit->academicPeriod->unitPeriods()->with('unit')->get()->keyBy('id');
        $chain = $this->periods->path($unit, $snapshot, $unit->academicPeriod);
        $isOpen = $unit->academicPeriod->status->value === 'OPEN'
            && $chain && ! $chain->contains(fn (UnitPeriod $record) => $record->status->value !== 'OPEN');
        $curricula = collect();
        $mappings = collect();
        $courses = collect();
        $students = collect();
        $lecturers = collect();
        $assignments = collect();
        $correctionHistory = collect();
        $batches = collect();

        if ($detailed) {
            $curricula = Curriculum::query()->where('unit_id', $unit->unit_id)->orderBy('code')->get();
            $mappings = CurriculumCohort::query()->where('curriculum_cohorts.unit_id', $unit->unit_id)
                ->join('curricula', 'curricula.id', '=', 'curriculum_cohorts.curriculum_id')
                ->select('curriculum_cohorts.*', 'curricula.code as curriculum_code')->orderBy('cohort_year')->get();
            $courses = CurriculumCourse::query()->where('curriculum_courses.unit_id', $unit->unit_id)
                ->join('curricula', 'curricula.id', '=', 'curriculum_courses.curriculum_id')
                ->join('courses', 'courses.id', '=', 'curriculum_courses.course_id')
                ->select('curriculum_courses.*', 'curricula.code as curriculum_code', 'courses.code as course_code', 'courses.name as course_name')
                ->orderBy('curriculum_id')->orderBy('semester_no')->paginate(25, ['*'], 'courses');
            $studentQuery = StudentSemesterRecord::query()->where('student_semester_records.unit_period_id', $unit->id)
                ->where('student_semester_records.observed_at', '<=', $cutoff->format('Y-m-d H:i:s.u'))
                ->join('students', 'students.id', '=', 'student_semester_records.student_id')
                ->leftJoin('curricula', 'curricula.id', '=', 'student_semester_records.curriculum_id')
                ->select('student_semester_records.*', 'students.nim', 'students.name', 'students.cohort_year', 'students.entry_path', 'curricula.code as curriculum_code')
                ->orderBy('students.nim');
            $students = $this->history->withEffectiveStatus($studentQuery, $cutoff)->paginate(25, ['*'], 'students');
            $correctionHistory = StudentStatusCorrection::query()->whereIn('student_semester_record_id', $students->pluck('id'))
                ->where('recorded_at', '<=', $cutoff->format('Y-m-d H:i:s.u'))->orderByDesc('recorded_at')->orderByDesc('id')->get()->groupBy('student_semester_record_id');

            if ($canImport) {
                $batches = ImportBatch::query()->where('unit_period_id', $unit->id)->where('requested_by', $actor->id)
                    ->orderByDesc('id')->paginate(15, ['*'], 'imports');
            }

            $lecturers = Lecturer::query()->where('homebase_unit_id', $unit->unit_id)->orderBy('personnel_code')->paginate(25, ['*'], 'lecturers');
            $assignments = LecturerAssignment::query()->where('lecturer_assignments.unit_period_id', $unit->id)
                ->join('lecturers', 'lecturers.id', '=', 'lecturer_assignments.lecturer_id')
                ->select('lecturer_assignments.*', 'lecturers.personnel_code', 'lecturers.name')
                ->orderBy('lecturers.personnel_code')->paginate(25, ['*'], 'assignments');
        }

        $paths = EntryPath::cases();
        $statuses = StudentStatus::cases();
        $datasets = AcademicImportDataset::cases();
        $reasons = StudentStatusCorrectionService::REASONS;

        return view('workspace.academic.show', compact('context', 'unit', 'summary', 'cutoff', 'detailed', 'canManage', 'canImport', 'canAssign', 'isOpen', 'curricula', 'mappings', 'courses', 'students', 'lecturers', 'assignments', 'paths', 'statuses', 'datasets', 'reasons', 'canCorrect', 'correctionHistory', 'batches'));
    }

    public function store(Request $request, int $unitPeriod, string $kind): RedirectResponse
    {
        $context = $this->context($request);
        $unit = $this->target($request, $context, $unitPeriod);
        $actor = $request->user();

        match ($kind) {
            'curriculum' => $this->admin->curriculum($actor, $context->id, $unit->id, $request->only(['code', 'name', 'effective_year'])),
            'mapping' => $this->admin->mapCohort($actor, $context->id, $unit->id, $request->only(['curriculum_code', 'cohort_year', 'entry_path'])),
            'course' => $this->admin->course($actor, $context->id, $unit->id, $request->only(['curriculum_code', 'code', 'name', 'semester_no', 'credits', 'course_type'])),
            'student' => $this->admin->student($actor, $context->id, $unit->id, $request->only(['nim', 'name', 'cohort_year', 'entry_path', 'curriculum_code', 'status'])),
            'lecturer' => $this->admin->lecturer($actor, $context->id, $unit->id, $request->only(['personnel_code', 'nidn', 'name', 'education', 'academic_rank'])),
            'assignment' => $this->admin->assignLecturer($actor, $context->id, $unit->id, $request->only(['personnel_code', 'assignment_type'])),
            default => abort(404),
        };

        return redirect()->route('workspace.academic.show', $unit->id)->with('status', 'Data akademik diproses.');
    }

    public function preview(Request $request, int $unitPeriod): RedirectResponse
    {
        $context = $this->context($request);
        $unit = $this->target($request, $context, $unitPeriod);
        $data = $request->validate([
            'dataset' => ['required', Rule::enum(AcademicImportDataset::class)],
            'file' => ['required', 'file', 'max:512', 'extensions:csv,xlsx'],
        ]);
        $file = $data['file'];
        $batch = $this->imports->preview($request->user(), $context->id, $unit->id, $file->getRealPath(), AcademicImportDataset::from($data['dataset']), strtolower($file->getClientOriginalExtension()));

        return redirect()->route('workspace.academic.batch', [$unit->id, $batch->id])->with('status', 'Preview selesai; data belum masuk catatan semester.');
    }

    public function batch(Request $request, int $unitPeriod, int $batch): View
    {
        $context = $this->context($request);
        $unit = $this->target($request, $context, $unitPeriod);
        $record = $this->imports->readBatch($request->user(), $context->id, $unit, $batch);
        // Do not render staged PII. Row number/status and validation errors
        // are sufficient for the operator to locate the original row.
        $rows = ImportRow::query()->where('import_batch_id', $record->id)->orderBy('row_no')->paginate(50);

        $expired = ImportRetention::expired($record);

        return view('workspace.academic.batch', compact('unit', 'record', 'rows', 'expired'));
    }

    public function commit(Request $request, int $unitPeriod, int $batch): RedirectResponse
    {
        $context = $this->context($request);
        $unit = $this->target($request, $context, $unitPeriod);
        $record = $this->imports->commit($request->user(), $context->id, $unit->id, $batch);

        return redirect()->route('workspace.academic.batch', [$unit->id, $record->id])->with('status', 'Impor selesai.');
    }

    public function discard(Request $request, int $unitPeriod, int $batch): RedirectResponse
    {
        $context = $this->context($request);
        $unit = $this->target($request, $context, $unitPeriod);
        $this->retention->discard($request->user(), $context->id, $unit, $batch);

        return redirect()->route('workspace.academic.batch', [$unit->id, $batch])->with('status', 'Payload sementara dibersihkan.');
    }

    public function correct(Request $request, int $unitPeriod, int $record): RedirectResponse
    {
        $context = $this->context($request);
        $unit = $this->target($request, $context, $unitPeriod);
        $this->corrections->correct($request->user(), $context->id, $unit->id, $record, $request->only(['expected_status', 'new_status', 'reason_code']));

        return redirect()->route('workspace.academic.show', $unit->id)->with('status', 'Koreksi status tercatat; fakta awal tetap tersimpan.');
    }

    private function target(Request $request, UserRoleAssignment $context, int $id): UnitPeriod
    {
        $unit = UnitPeriod::query()->where('university_id', $context->unit->university_id)->findOrFail($id);

        return $this->periods->requireUnit($request->user(), $context->id, $unit->academicPeriod, $id, 'academic.read');
    }

    private function permitted(Request $request, UserRoleAssignment $context, UnitPeriod $unit, string $permission): bool
    {
        return $this->periods->units($request->user(), $context->id, $unit->academicPeriod, $permission)->contains('id', $unit->id);
    }

    private function context(Request $request): UserRoleAssignment
    {
        $id = $request->session()->get('siprodi.assignment_id');
        $context = is_int($id) ? $this->resolver->resolve($request->user(), $id) : null;
        abort_unless($context, 403, 'Pilih penugasan aktif.');

        return $context;
    }
}
