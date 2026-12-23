<?php

namespace App\Http\Controllers;

use App\Models\AcademicPeriod;
use App\Models\AuthorizationRequest;
use App\Models\UserRoleAssignment;
use App\Services\Access\AccessResolver;
use App\Services\Periods\PeriodAccess;
use App\Services\Periods\PeriodAdministration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PeriodController extends Controller
{
    public function __construct(
        private AccessResolver $resolver,
        private PeriodAccess $access,
        private PeriodAdministration $periods,
    ) {}

    public function index(Request $request): View
    {
        $context = $this->context($request);
        $actor = $request->user();
        $universityId = $context->unit->university_id;
        $rootRead = $this->access->canManageUniversity($actor, $context->id, $universityId, 'period.read');
        $canManage = $this->access->canManageUniversity($actor, $context->id, $universityId, 'period.manage');
        $query = AcademicPeriod::query()->where('university_id', $universityId)
            ->orderByDesc('start_year')->orderByDesc('start_date');

        if (! $rootRead) {
            $ids = $this->resolver->unitIds($actor, $context->id, 'period.read');
            $query->whereHas('unitPeriods', fn ($q) => $q->whereIn('unit_id', $ids));
        }

        // Filter the historical snapshot before exposing rows, not afterwards
        // in the view. M1c lists only institution-scoped academic calendars.
        $periods = $query->get()->filter(fn (AcademicPeriod $period) => $rootRead || $this->access->units($actor, $context->id, $period)->isNotEmpty())->values();

        return view('workspace.periods.index', compact('context', 'periods', 'canManage'));
    }

    public function show(Request $request, int $period): View
    {
        $context = $this->context($request);
        $actor = $request->user();
        $record = AcademicPeriod::query()->where('university_id', $context->unit->university_id)->findOrFail($period);
        $units = $this->access->units($actor, $context->id, $record);
        $rootRead = $this->access->canManageUniversity($actor, $context->id, $record->university_id, 'period.read');
        abort_unless($rootRead || $units->isNotEmpty(), 404);

        $canManage = $this->access->canManageUniversity($actor, $context->id, $record->university_id, 'period.manage');
        $canReopen = $this->access->canManageUniversity($actor, $context->id, $record->university_id, 'period.reopen');
        $manageable = $canManage ? $this->access->units($actor, $context->id, $record, 'period.manage')->pluck('id')->all() : [];
        $reopenable = $canReopen ? $this->access->units($actor, $context->id, $record, 'period.reopen')->pluck('id')->all() : [];
        $requests = collect();

        if ($canManage || $canReopen) {
            $requests = AuthorizationRequest::query()->where('request_type', 'REOPEN_PERIOD')
                ->whereIn('unit_period_id', array_unique([...$manageable, ...$reopenable]))
                ->orderByDesc('id')->paginate(25);
        }

        $selectedId = $request->session()->get('siprodi.unit_period_id');
        $byId = $units->keyBy('id');
        $now = now('UTC');

        return view('workspace.periods.show', compact('context', 'record', 'units', 'byId', 'canManage', 'canReopen', 'manageable', 'reopenable', 'requests', 'selectedId', 'now'));
    }

    public function create(Request $request): RedirectResponse
    {
        $context = $this->context($request);
        $period = $this->periods->create($request->user(), $context->id, $this->schedule($request));

        return redirect()->route('workspace.periods.show', $period->id)->with('status', 'Periode draft dibuat.');
    }

    public function update(Request $request, int $period): RedirectResponse
    {
        $context = $this->context($request);
        $this->periods->updateDraft($request->user(), $context->id, $period, $this->schedule($request));

        return $this->backTo($period, 'Jadwal periode draft diperbarui.');
    }

    public function open(Request $request, int $period): RedirectResponse
    {
        $context = $this->context($request);
        $this->periods->open($request->user(), $context->id, $period);

        return $this->backTo($period, 'Periode dibuka; snapshot unit dibentuk.');
    }

    public function close(Request $request, int $period, int $unitPeriod): RedirectResponse
    {
        $context = $this->context($request);
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:1000'], 'reviewed' => ['accepted']]);
        $this->periods->close($request->user(), $context->id, $period, $unitPeriod, $data['reason'], true);

        return $this->backTo($period, 'Periode unit ditutup.');
    }

    public function requestReopen(Request $request, int $period, int $unitPeriod): RedirectResponse
    {
        $context = $this->context($request);
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:1000']]);
        $this->periods->requestReopen($request->user(), $context->id, $period, $unitPeriod, $data['reason']);

        return $this->backTo($period, 'Permintaan pembukaan kembali diajukan.');
    }

    public function decide(Request $request, int $period, int $authorization): RedirectResponse
    {
        $context = $this->context($request);
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'reject'])],
            'note' => ['required', 'string', 'min:3', 'max:1000'],
        ]);
        $this->periods->decideReopen($request->user(), $context->id, $period, $authorization, $data['decision'] === 'approve', $data['note']);

        return $this->backTo($period, 'Keputusan pembukaan kembali dicatat.');
    }

    public function select(Request $request, int $period, int $unitPeriod): RedirectResponse
    {
        $context = $this->context($request);
        $record = AcademicPeriod::query()->where('university_id', $context->unit->university_id)->findOrFail($period);
        $this->access->requireUnit($request->user(), $context->id, $record, $unitPeriod, 'period.read');
        $request->session()->put('siprodi.unit_period_id', $unitPeriod);

        return $this->backTo($period, 'Periode unit dipilih. Status dan izin diperiksa ulang saat tindakan berikutnya.');
    }

    private function context(Request $request): UserRoleAssignment
    {
        $id = $request->session()->get('siprodi.assignment_id');
        $context = is_int($id) ? $this->resolver->resolve($request->user(), $id) : null;

        if (! $context) {
            $request->session()->forget(['siprodi.assignment_id', 'siprodi.unit_period_id']);
            abort(403, 'Pilih penugasan aktif pada ruang kerja.');
        }

        return $context;
    }

    private function schedule(Request $request): array
    {
        return $request->only(['start_year', 'semester', 'start_date', 'end_date', 'proposal_due_at', 'report_due_at']);
    }

    private function backTo(int $period, string $message): RedirectResponse
    {
        return redirect()->route('workspace.periods.show', $period)->with('status', $message);
    }
}
