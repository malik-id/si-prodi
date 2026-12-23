<?php

namespace App\Http\Controllers;

use App\Enums\RoleCode;
use App\Enums\UnitType;
use App\Models\AuditLog;
use App\Models\OrganizationalUnit;
use App\Models\UserRoleAssignment;
use App\Services\Access\AccessAdministration;
use App\Services\Access\AccessResolver;
use App\Services\Access\AuditTrail;
use App\Services\Access\OrganizationAdministration;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WorkspaceController extends Controller
{
    public function __construct(
        private AccessResolver $access,
        private AuditTrail $audit,
        private AccessAdministration $accounts,
        private OrganizationAdministration $organization,
    ) {}

    public function index(Request $request): View
    {
        $actor = $request->user();
        $contexts = $this->access->assignments($actor);
        $selected = $this->selected($request);
        $units = collect();
        $managed = collect();
        $assignable = collect();
        $assignments = collect();
        $audits = collect();
        $roles = collect(RoleCode::cases())->reject(fn (RoleCode $role) => $role === RoleCode::SuperAdmin);

        if ($selected) {
            $units = OrganizationalUnit::query()
                ->whereIn('id', $this->access->unitIds($actor, $selected->id, 'organization.read'))
                ->orderBy('unit_type')->orderBy('code')->paginate(25, ['*'], 'units');
            $managed = OrganizationalUnit::query()
                ->whereIn('id', $this->access->unitIds($actor, $selected->id, 'organization.manage'))
                ->where('active', true)->orderBy('code')->get();
            $assignable = OrganizationalUnit::query()
                ->whereIn('id', $this->access->unitIds($actor, $selected->id, 'role.assign'))
                ->orderBy('code')->get();

            if ($assignable->isNotEmpty()) {
                $assignments = UserRoleAssignment::query()
                    ->whereIn('unit_id', $assignable->pluck('id'))
                    ->with(['user', 'role', 'unit'])
                    ->orderByDesc('id')->paginate(25, ['*'], 'assignments');
            }

            $auditIds = $this->access->unitIds($actor, $selected->id, 'audit.security.read');

            if ($auditIds !== []) {
                $audits = AuditLog::query()->whereIn('unit_id', $auditIds)
                    ->orderByDesc('id')->paginate(25, ['*'], 'audits');
            }
        }

        return view('workspace.index', compact('contexts', 'selected', 'units', 'managed', 'assignable', 'assignments', 'audits', 'roles'));
    }

    public function selectContext(Request $request): RedirectResponse
    {
        $input = $request->validate(['assignment_id' => ['required', 'integer', 'min:1']]);
        $actor = $request->user();
        $assignment = $this->access->resolve($actor, (int) $input['assignment_id']);
        abort_unless($assignment, 403);

        $this->audit->record('context.selected', 'user_role_assignment', $assignment->id, $actor->id, $assignment->unit_id);
        $request->session()->regenerate();
        $request->session()->forget('siprodi.unit_period_id');
        $request->session()->put('siprodi.assignment_id', $assignment->id);

        return redirect()->route('workspace.index')->with('status', 'Konteks kerja diperbarui.');
    }

    public function showUnit(Request $request, int $unit): View
    {
        $actor = $request->user();
        $selected = $this->requiredContext($request);
        $record = OrganizationalUnit::query()
            ->whereIn('id', $this->access->unitIds($actor, $selected->id, 'organization.read'))
            ->findOrFail($unit);
        Gate::forUser($actor)->authorize('view', [$record, $selected->id]);

        $canManage = Gate::forUser($actor)->allows('update', [$record, $selected->id]);
        $profile = $record->profileVersions()->whereNull('valid_to')->first()?->profile_json ?? [];
        $history = $record->hierarchyHistory()->with('parentUnit')->orderByDesc('valid_from')->paginate(20, ['*'], 'history');
        $profiles = $record->profileVersions()->orderByDesc('version_no')->paginate(20, ['*'], 'profiles');
        $officials = $record->officials()->orderByDesc('valid_from')->paginate(20, ['*'], 'officials');
        $faculties = $canManage
            ? OrganizationalUnit::query()->whereIn('id', $this->access->unitIds($actor, $selected->id, 'organization.manage'))
                ->where('unit_type', UnitType::Faculty->value)->where('active', true)->orderBy('code')->get()
            : collect();

        return view('workspace.unit', compact('selected', 'record', 'canManage', 'profile', 'history', 'profiles', 'officials', 'faculties'));
    }

    public function createUnit(Request $request): RedirectResponse
    {
        $context = $this->requiredContext($request);
        $data = $request->validate([
            'parent_id' => ['required', 'integer', 'min:1'],
            'type' => ['required', Rule::in([UnitType::Faculty->value, UnitType::StudyProgram->value])],
            'code' => ['required', 'string', 'max:191'],
            'name' => ['required', 'string', 'max:191'],
        ]);

        $unit = $this->organization->createUnit($request->user(), $context->id, (int) $data['parent_id'], UnitType::from($data['type']), $data['code'], $data['name']);

        return redirect()->route('workspace.units.show', $unit->id)->with('status', 'Unit ditambahkan.');
    }

    public function updateUnit(Request $request, int $unit): RedirectResponse
    {
        $context = $this->requiredContext($request);
        $actor = $request->user();
        $data = $request->validate([
            'operation' => ['required', Rule::in(['rename', 'activate', 'deactivate', 'move'])],
            'name' => ['required_if:operation,rename', 'nullable', 'string', 'max:191'],
            'parent_id' => ['required_if:operation,move', 'nullable', 'integer', 'min:1'],
        ]);

        match ($data['operation']) {
            'rename' => $this->organization->rename($actor, $context->id, $unit, $data['name']),
            'activate' => $this->organization->setActive($actor, $context->id, $unit, true),
            'deactivate' => $this->organization->setActive($actor, $context->id, $unit, false),
            'move' => $this->organization->move($actor, $context->id, $unit, (int) $data['parent_id']),
        };

        return redirect()->route('workspace.units.show', $unit)->with('status', 'Perubahan organisasi disimpan.');
    }

    public function profile(Request $request, int $unit): RedirectResponse
    {
        $context = $this->requiredContext($request);
        $data = $request->validate([
            'address' => ['nullable', 'string', 'max:1000'],
            'email' => ['nullable', 'email', 'max:191'],
            'website' => ['nullable', 'url:http,https', 'max:191'],
            'vision' => ['nullable', 'string', 'max:10000'],
            'mission' => ['nullable', 'string', 'max:20000'],
            'goals' => ['nullable', 'string', 'max:20000'],
            'objectives' => ['nullable', 'string', 'max:20000'],
        ]);

        foreach (['mission', 'goals', 'objectives'] as $key) {
            $data[$key] = array_values(array_filter(array_map('trim', preg_split('/\R/', $data[$key] ?? '') ?: []), fn ($value) => $value !== ''));
        }

        $this->organization->replaceProfile($request->user(), $context->id, $unit, $data);

        return redirect()->route('workspace.units.show', $unit)->with('status', 'Versi profil disimpan.');
    }

    public function official(Request $request, int $unit): RedirectResponse
    {
        $context = $this->requiredContext($request);
        $data = $request->validate([
            'operation' => ['required', Rule::in(['appoint', 'end'])],
            'position' => ['required', 'string', 'max:191'],
            'name' => ['required_if:operation,appoint', 'nullable', 'string', 'max:191'],
        ]);

        if ($data['operation'] === 'appoint') {
            $this->organization->appointOfficial($request->user(), $context->id, $unit, $data['position'], $data['name']);
        } else {
            $this->organization->endOfficial($request->user(), $context->id, $unit, $data['position']);
        }

        return redirect()->route('workspace.units.show', $unit)->with('status', 'Riwayat jabatan diperbarui.');
    }

    public function createAccount(Request $request): RedirectResponse
    {
        $context = $this->requiredContext($request);
        $data = $request->validate([
            'unit_id' => ['required', 'integer', 'min:1'],
            'role' => ['required', Rule::enum(RoleCode::class)],
            'name' => ['required', 'string', 'max:191'],
            'email' => ['required', 'email', 'max:191'],
            'password' => ['required', 'string', 'max:72', 'confirmed'],
            'valid_to' => ['nullable', 'date_format:Y-m-d\TH:i'],
        ]);

        $this->accounts->createAccount($request->user(), $context->id, (int) $data['unit_id'], RoleCode::from($data['role']), $data['name'], $data['email'], $data['password'], $this->expiry($data['valid_to'] ?? null));

        return redirect()->route('workspace.index')->with('status', 'Akun dan penugasan dibuat.');
    }

    public function grant(Request $request): RedirectResponse
    {
        $context = $this->requiredContext($request);
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'min:1'],
            'unit_id' => ['required', 'integer', 'min:1'],
            'role' => ['required', Rule::enum(RoleCode::class)],
            'valid_to' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'delegated_from_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $this->accounts->grant(
            $request->user(),
            $context->id,
            (int) $data['user_id'],
            (int) $data['unit_id'],
            RoleCode::from($data['role']),
            $this->expiry($data['valid_to'] ?? null),
            isset($data['delegated_from_id']) ? (int) $data['delegated_from_id'] : null,
        );

        return redirect()->route('workspace.index')->with('status', 'Penugasan baru disimpan.');
    }

    public function revoke(Request $request, int $assignment): RedirectResponse
    {
        $context = $this->requiredContext($request);
        $this->accounts->revoke($request->user(), $context->id, $assignment);

        return redirect()->route('workspace.index')->with('status', 'Penugasan dicabut.');
    }

    public function accountStatus(Request $request, int $user): RedirectResponse
    {
        $context = $this->requiredContext($request);
        $data = $request->validate([
            'unit_id' => ['required', 'integer', 'min:1'],
            'active' => ['required', 'boolean'],
        ]);
        $this->accounts->setAccountActive($request->user(), $context->id, (int) $data['unit_id'], $user, (bool) $data['active']);

        return redirect()->route('workspace.index')->with('status', 'Status akun diperbarui.');
    }

    private function selected(Request $request): ?UserRoleAssignment
    {
        $id = $request->session()->get('siprodi.assignment_id');
        $assignment = is_int($id) ? $this->access->resolve($request->user(), $id) : null;

        if (! $assignment) {
            $request->session()->forget(['siprodi.assignment_id', 'siprodi.unit_period_id']);
        }

        return $assignment;
    }

    private function requiredContext(Request $request): UserRoleAssignment
    {
        $context = $this->selected($request);
        abort_unless($context, 403, 'Pilih penugasan aktif terlebih dahulu.');

        return $context;
    }

    private function expiry(?string $value): ?CarbonImmutable
    {
        return $value === null ? null : CarbonImmutable::createFromFormat('Y-m-d\TH:i', $value, config('siprodi.display_timezone'))->startOfMinute()->utc();
    }
}
