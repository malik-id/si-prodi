<?php

namespace App\Http\Controllers;

use App\Enums\PeriodStatus;
use App\Enums\UnitType;
use App\Models\AcademicPeriod;
use App\Models\UnitPeriod;
use App\Models\UserRoleAssignment;
use App\Services\Access\AccessResolver;
use App\Services\Periods\PeriodAccess;
use App\Services\Planning\PlanningService;
use App\Services\Planning\ProposalAddendum;
use App\Services\Planning\ProposalArtifacts;
use App\Services\Planning\ProposalWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ProposalReviewController extends Controller
{
    public function __construct(
        private AccessResolver $resolver,
        private PeriodAccess $periods,
        private PlanningService $plans,
        private ProposalWorkflow $workflow,
        private ProposalArtifacts $artifacts,
        private ProposalAddendum $addenda,
    ) {}

    public function index(Request $request): View
    {
        $context = $this->context($request);
        $actor = $request->user();
        $units = collect();
        $configuration = collect();

        foreach (AcademicPeriod::query()->where('university_id', $context->unit->university_id)->orderByDesc('start_date')->get() as $period) {
            $units = $units->concat($this->periods->units($actor, $context->id, $period, 'plan.read'));
            $root = $this->periods->units($actor, $context->id, $period, 'plan.catalog.manage')
                ->first(fn (UnitPeriod $unit) => $unit->unit->unit_type === UnitType::University && $unit->status === PeriodStatus::Open);

            if ($root && $period->status === PeriodStatus::Open) {
                foreach ($period->unitPeriods()->with('unit')->where('status', 'OPEN')->get() as $unit) {
                    if ($unit->unit->unit_type === UnitType::StudyProgram && $unit->requires_proposal) {
                        $configuration->push(['root' => $root, 'unit' => $unit, 'configured' => $this->workflow->definition($unit) !== null]);
                    }
                }
            }
        }

        $ids = $units->pluck('id');
        $items = DB::table('document_versions as v')->join('documents as d', 'd.id', '=', 'v.document_id')
            ->where('d.document_type', 'PROPOSAL')->whereIn('d.unit_period_id', $ids)
            ->whereIn('v.status', ['SUBMITTED', 'IN_REVIEW', 'REVISION_REQUIRED', 'REJECTED', 'APPROVED', 'SUPERSEDED'])
            ->select('v.id', 'v.version_no', 'v.status', 'd.unit_period_id')
            ->orderByDesc('v.id')->paginate(30, ['*'], 'documents');
        $byUnit = $units->keyBy('id');

        // Inbox is restricted to the current mandate and recipient; revoked
        // access never leaves a usable notification link into the old scope.
        $notifications = DB::table('notifications')->where('recipient_user_id', $actor->id)
            ->whereIn('unit_period_id', $ids)->where('type', 'like', 'PROPOSAL_%')
            ->orderByDesc('id')->paginate(30, ['*'], 'notifications');

        return view('workspace.review.index', compact('context', 'configuration', 'items', 'byUnit', 'notifications'));
    }

    public function show(Request $request, int $unitPeriod, int $version): View
    {
        $context = $this->context($request);
        $unit = $this->target($request, $context, $unitPeriod);
        $plan = $this->plans->preview($request->user(), $context->id, $unit, $version);
        $record = $plan['version'];
        $step = DB::table('document_review_steps')->where('document_version_id', $record->id)->where('status', 'ACTIVE')->first();
        $history = DB::table('document_versions')->where('document_id', $record->document_id)->orderByDesc('version_no')->get();
        $events = DB::table('document_events')->where('document_version_id', $record->id)->orderBy('id')->get();
        $snapshot = $unit->academicPeriod->unitPeriods()->with('unit')->get()->keyBy('id');
        $chain = $this->periods->path($unit, $snapshot, $unit->academicPeriod);
        $open = $unit->academicPeriod->status === PeriodStatus::Open && $chain !== null
            && ! $chain->contains(fn (UnitPeriod $item) => $item->status !== PeriodStatus::Open);
        $latest = $history->first()->id === $record->id;
        $canSubmit = $latest && $open && $record->status === 'DRAFT'
            && $unit->unit->unit_type === UnitType::StudyProgram
            && $this->permits($request, $context, $unit, 'plan.submit');
        $canReview = $latest && $open && $step && $this->workflow->mayReview($request->user(), $context->id, $unit, $record, $step, 'plan.review');
        $canDecide = $latest && $open && $step && $this->workflow->mayReview($request->user(), $context->id, $unit, $record, $step, 'plan.decide');
        $canRevise = $latest && $open && $record->status === 'REVISION_REQUIRED'
            && $this->permits($request, $context, $unit, 'plan.edit');
        $configured = $this->workflow->definition($unit) !== null;
        $artifactStatus = in_array($record->status, ['IN_REVIEW', 'APPROVED', 'SUPERSEDED'], true) ? $this->artifacts->status($record, $unit) : null;

        $requests = DB::table('authorization_requests')->where('unit_period_id', $unit->id)
            ->where('request_type', 'ADDENDUM')->where('document_version_id', $record->id)->orderByDesc('id')->get();
        $pending = $requests->firstWhere('status', 'PENDING');
        $sourceActive = $record->status === 'APPROVED' && $plan['document']->active_version_id === $record->id;
        $idle = $sourceActive && $this->addenda->idle($plan['document']);
        $canRequestAddendum = $open && $idle && ! $pending && $this->addenda->mayRequest($request->user(), $context->id, $unit);
        $canDecideAddendum = $open && $idle && $pending && $this->addenda->mayDecide($request->user(), $context->id, $unit, $pending->requested_by);

        return view('workspace.review.show', [...$plan, ...compact('unit', 'history', 'events', 'step', 'configured', 'canSubmit', 'canReview', 'canDecide', 'canRevise', 'artifactStatus', 'requests', 'pending', 'sourceActive', 'canRequestAddendum', 'canDecideAddendum')]);
    }

    public function requestAddendum(Request $request, int $unitPeriod, int $version): RedirectResponse
    {
        $context = $this->context($request);
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:4000']]);
        $this->addenda->request($request->user(), $context->id, $unitPeriod, $version, $this->expected($request), $data['reason']);

        return $this->back($unitPeriod, $version, 'Permohonan addendum tercatat; versi aktif tetap berlaku.');
    }

    public function decideAddendum(Request $request, int $unitPeriod, int $version, int $authorization): RedirectResponse
    {
        $context = $this->context($request);
        $data = $request->validate(['decision' => ['required', 'in:authorize,reject'], 'note' => ['required', 'string', 'min:3', 'max:4000']]);
        $next = $this->addenda->decide($request->user(), $context->id, $unitPeriod, $version, $this->expected($request), $authorization, $data['decision'] === 'authorize', $data['note']);

        return $this->back($unitPeriod, $next ?? $version, $next ? 'Otorisasi digunakan untuk membuat draft addendum; belum disahkan.' : 'Permohonan addendum ditolak.');
    }

    public function configure(Request $request, int $root, int $unitPeriod): RedirectResponse
    {
        $context = $this->context($request);
        $request->validate(['pilot' => ['accepted']]);
        $this->workflow->configure($request->user(), $context->id, $root, $unitPeriod);

        return redirect()->route('workspace.review.index')->with('status', 'Alur review pilot prodi diaktifkan.');
    }

    public function submit(Request $request, int $unitPeriod, int $version): RedirectResponse
    {
        $context = $this->context($request);
        $this->workflow->submit($request->user(), $context->id, $unitPeriod, $version, $this->expected($request));

        return $this->back($unitPeriod, $version, 'Usulan diajukan dan snapshot dibekukan.');
    }

    public function review(Request $request, int $unitPeriod, int $version): RedirectResponse
    {
        $context = $this->context($request);
        $data = $request->validate([
            'action' => ['required', 'in:start,comment,revise,reject,approve'],
            'note' => ['nullable', 'string', 'max:4000'],
            'artifact_token' => ['nullable', 'string', 'regex:/\A[a-f0-9]{64}\z/'],
            'qa_reviewed' => ['nullable', 'accepted'],
        ]);
        $this->workflow->review($request->user(), $context->id, $unitPeriod, $version, $this->expected($request), $data['action'], $data['note'] ?? null, $data['artifact_token'] ?? null, $request->boolean('qa_reviewed'));

        return $this->back($unitPeriod, $version, 'Tindakan review tercatat.');
    }

    public function prepare(Request $request, int $unitPeriod, int $version): RedirectResponse
    {
        $context = $this->context($request);
        $this->workflow->prepareArtifacts($request->user(), $context->id, $unitPeriod, $version, $this->expected($request));

        return $this->back($unitPeriod, $version, 'Pasangan artefak tersedia; periksa keduanya sebelum pengesahan.');
    }

    public function download(Request $request, int $unitPeriod, int $version, string $format): Response
    {
        $context = $this->context($request);
        $unit = $this->target($request, $context, $unitPeriod);
        $record = $this->plans->preview($request->user(), $context->id, $unit, $version)['version'];
        abort_unless(in_array($record->status, ['IN_REVIEW', 'APPROVED', 'SUPERSEDED'], true), 404);
        abort_unless(in_array($format, ['docx', 'pdf'], true), 404);
        $pair = $this->artifacts->verifiedPair($record, $unit);
        $filename = 'usulan-'.$record->document_id.'-v'.$record->version_no.'.'.$format;
        $mime = $format === 'pdf' ? 'application/pdf' : 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';

        // Return exactly the bytes whose hash was verified, not a later file read.
        return response($pair['files'][strtoupper($format)], 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function revise(Request $request, int $unitPeriod, int $version): RedirectResponse
    {
        $context = $this->context($request);
        $next = $this->workflow->revise($request->user(), $context->id, $unitPeriod, $version, $this->expected($request));

        return $this->back($unitPeriod, $next, 'Draft revisi dibuat; versi asal tetap tersimpan.');
    }

    public function notification(Request $request, int $notification): RedirectResponse
    {
        $context = $this->context($request);
        $item = DB::table('notifications')->where('recipient_user_id', $request->user()->id)
            ->where('type', 'like', 'PROPOSAL_%')->find($notification);
        abort_unless($item && $item->unit_period_id, 404);
        $unit = $this->target($request, $context, $item->unit_period_id);
        $payload = json_decode($item->payload, true, 512, JSON_THROW_ON_ERROR);
        $version = (int) ($payload['document_version_id'] ?? 0);
        $this->plans->preview($request->user(), $context->id, $unit, $version);
        DB::table('notifications')->where('id', $item->id)->where('recipient_user_id', $request->user()->id)
            ->whereNull('read_at')->update(['read_at' => now('UTC')->format('Y-m-d H:i:s.u')]);

        return redirect()->route('workspace.review.show', [$unit->id, $version]);
    }

    private function target(Request $request, UserRoleAssignment $context, int $id): UnitPeriod
    {
        $unit = UnitPeriod::query()->where('university_id', $context->unit->university_id)->findOrFail($id);

        return $this->periods->requireUnit($request->user(), $context->id, $unit->academicPeriod, $id, 'plan.read');
    }

    private function permits(Request $request, UserRoleAssignment $context, UnitPeriod $unit, string $permission): bool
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

    private function expected(Request $request): int
    {
        return (int) $request->validate(['lock_version' => ['required', 'integer', 'min:0', 'max:4294967294']])['lock_version'];
    }

    private function back(int $unit, int $version, string $message): RedirectResponse
    {
        return redirect()->route('workspace.review.show', [$unit, $version])->with('status', $message);
    }
}
